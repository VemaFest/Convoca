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
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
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
     * @throws ValidationException si el monto supera el saldo (RN-05)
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
                // Como error de validación, para que el formulario conserve lo escrito.
                $saldo = $this->saldoSiExcede($inscripcion, (string) $datos['monto']);

                if ($saldo !== null) {
                    throw ValidationException::withMessages(['monto' => "El saldo es de L {$saldo}: el pago no puede superarlo."]);
                }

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
     * RN-05: la suma de los pagos no supera el monto. Se compara en la base contra el saldo de la vista, que no
     * cuenta los anulados (RN-44), con DECIMAL y no con floats. Va con el evento ya bloqueado, para que dos pagos a
     * la vez no se repartan el mismo saldo.
     *
     * @return string|null el saldo, escrito para mostrarlo, si el monto no cabe
     */
    private function saldoSiExcede(Inscripcion $inscripcion, string $monto): ?string
    {
        $saldo = fn () => Inscripcion::query()
            ->join('vista_inscripciones_saldo as v', 'v.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->whereKey($inscripcion->getKey());

        if ($saldo()->whereRaw('v.saldo >= CAST(? AS DECIMAL(10,2))', [$monto])->exists()) {
            return null;
        }

        return number_format((float) $saldo()->value('v.saldo'), 2); // solo para mostrarlo
    }

    /**
     * El comprobante, para verlo en el navegador o bajarlo. Autorizar es de quien llama.
     */
    public function comprobante(Pago $pago, bool $descargar): StreamedResponse
    {
        $disco = Storage::disk(self::DISCO);
        $ruta = $pago->comprobante_path;
        abort_if($ruta === null || ! $disco->exists($ruta), 404);

        $nombre = "comprobante-{$pago->getKey()}.".pathinfo($ruta, PATHINFO_EXTENSION);
        $cabeceras = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        return $descargar ? $disco->download($ruta, $nombre, $cabeceras) : $disco->response($ruta, $nombre, $cabeceras);
    }

    /**
     * Anular es borrar de forma suave (RN-44). Se permite en cualquier estado del evento y de la inscripción: es
     * corregir un error (RN-41).
     */
    public function anular(Pago $pago): void
    {
        $evento = $pago->inscripcion->evento;

        DB::transaction(function () use ($pago, $evento): void {
            $this->cupo->bloquear($evento);
            $pago->delete();
        });
    }

    /**
     * Restaurar cuenta como registrar (RN-44, RN-46): tiene que poder cobrarse y caber en el saldo.
     *
     * @throws ReglaDeNegocio
     */
    public function restaurar(Pago $pago): void
    {
        $inscripcion = $pago->inscripcion;
        $evento = $inscripcion->evento;

        DB::transaction(function () use ($pago, $inscripcion, $evento): void {
            $this->cupo->bloquear($evento);
            $this->exigirCobrable($inscripcion, $evento->refresh());

            $saldo = $this->saldoSiExcede($inscripcion, (string) $pago->monto);

            if ($saldo !== null) {
                throw new ReglaDeNegocio("No se puede restaurar: el saldo es de L {$saldo} y el pago no cabe.");
            }

            $pago->restore();
        });
    }

    /**
     * RN-46 como sí o no, para decidir si se ofrece el botón.
     */
    public function admiteCobro(Inscripcion $inscripcion, Evento $evento): bool
    {
        return $evento->id_estado_evento !== EstadoEvento::CANCELADO
            && Inscripcion::query()->whereKey($inscripcion->getKey())
                ->whereIn('id_estado_inscripcion', [EstadoInscripcion::PENDIENTE, EstadoInscripcion::CONFIRMADA])
                ->exists();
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

        if (! $this->admiteCobro($inscripcion, $evento)) {
            throw new ReglaDeNegocio('Solo se cobra una inscripción Pendiente o Confirmada: en Lista de espera no hay lugar y una Cancelada no se cobra.');
        }
    }
}
