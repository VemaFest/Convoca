<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\CambiarPasswordRequest;
use App\Services\PerfilService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Lo que el usuario hace sobre su propia cuenta (RF-MT-14). Sin policy ni inquilino: cualquier
 * usuario autenticado, también el Superadministrador, y siempre sobre sí mismo (`$request->user()`,
 * nunca un id de la petición).
 */
class PerfilController extends Controller
{
    public function password(): View
    {
        return view('perfil.password');
    }

    /**
     * Quien cambió la contraseña porque era obligatorio (primer ingreso, RF-MT-16) va al Panel, que es a donde quería
     * llegar. Quien vino por su cuenta se queda en la pantalla.
     */
    public function cambiarPassword(CambiarPasswordRequest $request, PerfilService $perfil): RedirectResponse
    {
        $eraObligatorio = $request->user()->debeCambiarPassword(); // antes de guardar: el cambio llena la columna

        $perfil->cambiarPassword($request->user(), $request->validated('password'), $request->session()->getId(), null);
        $request->limpiarIntentos();

        return redirect()->route($eraObligatorio ? 'inicio' : 'perfil.password')->with('ok', 'Contraseña cambiada. Se cerraron tus otras sesiones.');
    }
}
