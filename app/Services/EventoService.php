<?php

namespace App\Services;

use App\Models\Evento;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Altas de los eventos de la organización en la que se actúa. La organización la fija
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
}
