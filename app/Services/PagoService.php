<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Pago;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Escrituras de pagos, compartidas por la web y la API.
 */
class PagoService
{
    /**
     * El disco de los comprobantes, por su nombre y nunca el de omisión (RD-14): cambiar `FILESYSTEM_DISK` no
     * puede volverlos públicos.
     */
    public const DISCO = 'local';

    private const CARPETA = 'comprobantes';

    public function __construct(private CupoService $cupo) {}

    /**
     * @param  array{id_metodo_pago: int|string, monto: string, fecha_pago: string, referencia?: ?string}  $datos
     *
     * @throws ReglaDeNegocio si no se le puede cobrar (RN-46)
     */
    public function registrar(Inscripcion $inscripcion, array $datos, ?UploadedFile $comprobante = null): Pago
    {
        $ruta = null;

        if ($comprobante !== null) {
            // Nombre generado, nunca el original (RNF-10).
            $ruta = $comprobante->store(self::CARPETA, self::DISCO)
                ?: throw new RuntimeException('No se pudo guardar el comprobante.');
        }

        // Fuera de la transacción: la primera lectura de adentro tiene que ser el bloqueo del evento.
        $evento = $inscripcion->evento;

        try {
            return DB::transaction(function () use ($inscripcion, $evento, $datos, $ruta): Pago {
                $this->cupo->bloquear($evento);
                $this->exigirCobrable($inscripcion, $evento->refresh());

                $pago = new Pago([
                    'id_metodo_pago' => $datos['id_metodo_pago'],
                    'monto' => $datos['monto'],
                    'fecha_pago' => $datos['fecha_pago'],
                    'referencia' => $datos['referencia'] ?? null,
                ]);
                $pago->id_inscripcion = $inscripcion->getKey();
                $pago->comprobante_path = $ruta;
                $pago->save();

                return $pago;
            });
        } catch (Throwable $error) {
            if ($ruta !== null) {
                Storage::disk(self::DISCO)->delete($ruta);
            }

            throw $error;
        }
    }

    /**
     * RN-46, las dos condiciones a la vez: el evento no está Cancelado y la inscripción está Pendiente o
     * Confirmada. El estado de la inscripción se relee de la base.
     *
     * @throws ReglaDeNegocio
     */
    public function exigirCobrable(Inscripcion $inscripcion, Evento $evento): void
    {
        if ($evento->id_estado_evento === EstadoEvento::CANCELADO) {
            throw new ReglaDeNegocio('En un evento Cancelado no se registran pagos.');
        }

        $cobrable = Inscripcion::query()->whereKey($inscripcion->getKey())
            ->whereIn('id_estado_inscripcion', [EstadoInscripcion::PENDIENTE, EstadoInscripcion::CONFIRMADA])
            ->exists();

        if (! $cobrable) {
            throw new ReglaDeNegocio('Solo se cobra una inscripción Pendiente o Confirmada: en Lista de espera no hay lugar y una Cancelada no se cobra.');
        }
    }
}
