<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\Evento;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Altas y cambios de los eventos de la organización en la que se actúa. La organización la fija
 * `PerteneceAOrganizacion` desde el inquilino y el estado nace en Borrador: ninguno viene de la petición.
 */
class EventoService
{
    /** Carpeta de los logos de evento en el disco `public`. */
    public const CARPETA_LOGOS = 'logos-eventos';

    /**
     * @param  array<string, mixed>  $datos  lo validado, sin el archivo
     */
    public function crear(array $datos, ?UploadedFile $logo = null): Evento
    {
        $evento = new Evento($datos);
        $ruta = $logo?->store(self::CARPETA_LOGOS, 'public');

        // La ruta del archivo no es asignable en masa (CLAUDE.md §3.7).
        $evento->logo_path = $ruta ?: null;

        try {
            $evento->save();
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

        $anterior = $evento->logo_path;
        $nueva = $logo?->store(self::CARPETA_LOGOS, 'public') ?: null;

        $evento->fill($datos);

        if ($nueva !== null) {
            $evento->logo_path = $nueva;
        } elseif ($quitarLogo) {
            $evento->logo_path = null;
        }

        try {
            $evento->save();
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
     * Baja suave, en cualquier estado. El logo se conserva: restaurarlo tiene que devolverlo entero.
     */
    public function eliminar(Evento $evento): void
    {
        $evento->delete();
    }

    /**
     * RN-36: no vuelve un evento cuyo tipo o cuya sede están en la papelera.
     *
     * @throws ReglaDeNegocio
     */
    public function restaurar(Evento $evento): Evento
    {
        if ($evento->tipoEvento->trashed()) {
            throw new ReglaDeNegocio("No se puede restaurar: su tipo «{$evento->tipoEvento->nombre_tipo_evento}» está en la papelera. Restauralo primero.");
        }

        if ($evento->sede?->trashed()) {
            throw new ReglaDeNegocio("No se puede restaurar: su sede «{$evento->sede->nombre_sede}» está en la papelera. Restaurala primero.");
        }

        $evento->restore();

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
