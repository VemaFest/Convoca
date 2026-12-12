<?php

namespace App\Support;

use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Registro de las acciones que tienen que dejar rastro. Por ahora escribe en el
 * canal `auditoria` (storage/logs/auditoria.log); cuando exista la bitácora de
 * cambios (RF-MT-09) se escribe ahí, sin cambiar a quien llama.
 */
class Auditoria
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public static function registrar(string $accion, User $usuario, ?Organizacion $organizacion = null, array $extra = []): void
    {
        Log::channel('auditoria')->info($accion, [
            'usuario' => $usuario->getKey(),
            'organizacion' => $organizacion?->getKey(),
            'ip' => request()->ip(),
        ] + $extra);
    }
}
