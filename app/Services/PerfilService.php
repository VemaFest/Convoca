<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lo que un usuario hace sobre su propia cuenta. No es gestión de usuarios: no pasa por el inquilino
 * ni por `UserPolicy`, y lo puede hacer cualquier usuario autenticado, también el Superadministrador.
 */
class PerfilService
{
    /**
     * Cambio de contraseña propio (RF-MT-14). Lo contrario del restablecimiento por un administrador,
     * que revoca todo: acá se conserva lo desde donde se hace el cambio y se cierra lo demás, porque
     * quien cambia su contraseña suele sospechar que alguien más la tiene.
     *
     * - Web: se conserva la sesión actual; se cierran las demás sesiones y se revocan todos los tokens.
     * - API: se conserva el token con el que se hizo la petición; se revocan los demás tokens y se
     *   cierran todas las sesiones.
     *
     * Rota además el `remember_token`, para que ninguna cookie «recordarme» anterior siga valiendo.
     */
    public function cambiarPassword(User $usuario, string $nueva, ?string $sesionActual, ?int $tokenActual): void
    {
        DB::transaction(function () use ($usuario, $nueva, $sesionActual, $tokenActual): void {
            $usuario->password = $nueva;
            $usuario->password_changed_at = now(); // RN-33: la cambió la propia persona.
            $usuario->setRememberToken(Str::random(60));
            $usuario->save();

            $usuario->tokens()->when($tokenActual !== null, fn ($q) => $q->where('id', '!=', $tokenActual))->delete();

            DB::table('sessions')
                ->where('user_id', $usuario->id)
                ->when($sesionActual !== null, fn ($q) => $q->where('id', '!=', $sesionActual))
                ->delete();
        });
    }
}
