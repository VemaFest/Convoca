<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Inicia sesión con usuario y contraseña. Regenera la sesión al entrar
     * para evitar la fijación de sesión.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $request->asegurarSinLimite();

        if (! Auth::attempt($request->validated())) {
            $request->registrarFallo();

            return back()
                ->withErrors(['username' => 'Credenciales inválidas.'])
                ->onlyInput('username');
        }

        $request->limpiarIntentos();

        // RF-MT-06: una organización suspendida o vencida no deja entrar, y se dice por qué.
        if (($motivo = Auth::user()->motivoDeNegacionPorOrganizacion()) !== null) {
            Auth::guard('web')->logout();

            return back()->withErrors(['username' => $motivo])->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    /**
     * Cierra la sesión, invalida la actual y regenera el token CSRF.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
