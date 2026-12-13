<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Participante;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Support\Bloqueo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Altas y cambios de los eventos de la organización en la que se actúa. La organización la fija
 * `PerteneceAOrganizacion` desde el inquilino y el estado nace en Borrador: ninguno viene de la petición.
 */
class EventoService
{
    /** Carpeta de los logos de evento en el disco `public`. */
    public const CARPETA_LOGOS = 'logos-eventos';

    public function __construct(private LimiteDelPlan $limite, private CupoService $cupo) {}

    /**
     * El límite del plan se comprueba acá, en la misma transacción que guarda. Se informa como error de
     * validación, y no como `ReglaDeNegocio`, para que el formulario conserve lo escrito (también en el diálogo).
     *
     * @param  array<string, mixed>  $datos  lo validado, sin el archivo
     *
     * @throws ValidationException si el plan no admite otro evento (RN-08)
     */
    public function crear(array $datos, ?UploadedFile $logo = null): Evento
    {
        $evento = new Evento($datos);
        $ruta = $logo?->store(self::CARPETA_LOGOS, 'public');

        // La ruta del archivo no es asignable en masa (CLAUDE.md §3.7).
        $evento->logo_path = $ruta ?: null;

        try {
            DB::transaction(function () use ($evento): void {
                $aviso = $this->limite->avisoDeEventos(bloquear: true);

                if ($aviso !== null) {
                    throw ValidationException::withMessages(['plan' => $aviso]);
                }

                $this->exigirCatalogosVigentes($evento);
                $evento->save();
            });
        } catch (Throwable $error) {
            // Sin evento, el archivo quedaría huérfano.
            if ($ruta) {
                Storage::disk('public')->delete($ruta);
            }

            throw $error;
        }

        return $evento;
    }

    /**
     * @param  array<string, mixed>  $datos  lo validado, sin el archivo
     *
     * @throws ReglaDeNegocio si el evento está en un estado de solo lectura
     */
    public function actualizar(Evento $evento, array $datos, ?UploadedFile $logo = null, bool $quitarLogo = false): Evento
    {
        $this->exigirEditable($evento);

        $nueva = $logo?->store(self::CARPETA_LOGOS, 'public') ?: null;
        $anterior = null;

        try {
            Bloqueo::sobre([$evento], function () use ($evento, $datos, $nueva, $quitarLogo, &$anterior): void {
                $this->exigirEditable($evento); // pudo terminarse mientras tanto.
                $anterior = $evento->logo_path;
                $evento->fill($datos);

                if ($nueva !== null) {
                    $evento->logo_path = $nueva;
                } elseif ($quitarLogo) {
                    $evento->logo_path = null;
                }

                $this->exigirCatalogosVigentes($evento);
                $this->exigirCupoSuficiente($evento);
                $evento->save();
            });
        } catch (Throwable $error) {
            if ($nueva !== null) {
                Storage::disk('public')->delete($nueva);
            }

            throw $error;
        }

        if ($anterior !== null && $anterior !== $evento->logo_path) {
            Storage::disk('public')->delete($anterior);
        }

        return $evento;
    }

    /**
     * RN-47: un evento sin terminar no vuelve con inscripciones activas de participantes que están en la papelera
     * (se pudieron eliminar mientras el evento estaba en la papelera). Se bloquean: es el bloqueo de quien elimina.
     *
     * @throws ReglaDeNegocio
     */
    private function exigirInscritosActivos(Evento $evento): void
    {
        $ids = $evento->inscripciones()
            ->where('id_estado_inscripcion', '!=', EstadoInscripcion::CANCELADA)
            ->pluck('id_participante');

        $borrado = Participante::withTrashed()->whereKey($ids)->lockForUpdate()->get()->first(fn (Participante $p) => $p->trashed());

        if ($borrado !== null) {
            throw new ReglaDeNegocio("No se puede restaurar: {$borrado->nombreCompleto()} está inscrito y está en la papelera de participantes. Restauralo primero.");
        }
    }

    /**
     * RN-01 / RN-36: el tipo y la sede elegidos siguen activos en la organización. El formulario ya lo comprobó,
     * pero pudieron borrarse después: se vuelve a ver bajo el mismo bloqueo que toma quien los borra.
     *
     * @throws ValidationException
     */
    private function exigirCatalogosVigentes(Evento $evento): void
    {
        if (Bloqueo::vigente(TipoEvento::query()->whereKey($evento->id_tipo_evento)) === null) {
            throw ValidationException::withMessages(['id_tipo_evento' => 'Elegí un tipo de evento de tu organización.']);
        }

        if ($evento->id_sede !== null && Bloqueo::vigente(Sede::query()->whereKey($evento->id_sede)) === null) {
            throw ValidationException::withMessages(['id_sede' => 'Elegí una sede de tu organización, o dejala sin definir.']);
        }
    }

    /**
     * RN-43: el cupo no baja por debajo de las Confirmadas. Como error de validación, para que el formulario
     * conserve lo escrito.
     *
     * @throws ValidationException
     */
    private function exigirCupoSuficiente(Evento $evento): void
    {
        if ($evento->cupo === null) {
            return;
        }

        $confirmados = $this->cupo->confirmados($evento);

        if ($evento->cupo < $confirmados) {
            throw ValidationException::withMessages(['cupo' => "Hay {$confirmados} inscripciones confirmadas: el cupo no puede ser menor."]);
        }
    }

    /**
     * Baja suave, en cualquier estado. El logo se conserva: restaurarlo tiene que devolverlo entero.
     */
    public function eliminar(Evento $evento): void
    {
        $evento->delete();
    }

    /**
     * RN-36: un evento sin terminar no vuelve si su tipo o su sede están en la papelera; uno Finalizado o
     * Cancelado sí, porque solo los nombra. RN-08: no vuelve ninguno que no quepa en el plan.
     *
     * @throws ReglaDeNegocio
     */
    public function restaurar(Evento $evento): Evento
    {
        DB::transaction(function () use ($evento): void {
            // El límite va primero: su bloqueo (la organización) es el primero del orden de Bloqueo.
            $aviso = $this->limite->avisoDeEventos(bloquear: true);
            Bloqueo::tomar($evento);

            if (! $evento->esSoloLectura()) {
                Bloqueo::tomar($tipo = $evento->tipoEvento);

                if ($tipo->trashed()) {
                    throw new ReglaDeNegocio("No se puede restaurar: su tipo «{$tipo->nombre_tipo_evento}» está en la papelera. Restauralo primero.");
                }

                if (($sede = $evento->sede) !== null) {
                    Bloqueo::tomar($sede);
                }

                if ($sede?->trashed()) {
                    throw new ReglaDeNegocio("No se puede restaurar: su sede «{$sede->nombre_sede}» está en la papelera. Restaurala primero.");
                }
            }

            if ($aviso !== null) {
                throw new ReglaDeNegocio("No se puede restaurar. {$aviso}");
            }

            $evento->restore();

            // Después de restaurar, para que sus inscripciones se vean; si no pasa, la transacción deshace todo.
            if (! $evento->esSoloLectura()) {
                $this->exigirInscritosActivos($evento);
            }
        });

        return $evento;
    }

    /**
     * La regla vive en el servicio y no en la policy: `Gate::before` le concede todo al Superadministrador, y
     * un evento terminado tampoco lo edita él.
     */
    public function exigirEditable(Evento $evento): void
    {
        if ($evento->esSoloLectura()) {
            throw new ReglaDeNegocio("No se puede editar un evento {$evento->estado->nombre_estado_evento}.");
        }
    }
}
