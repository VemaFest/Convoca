<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Organizacion;
use App\Support\Inquilino;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * El Superadministrador entra a una organización y sale de ella. Es el único
 * cambio de contexto: queda en la sesión y en la auditoría.
 */
class InquilinoController extends Controller
{
    public function entrar(Organizacion $organizacion): RedirectResponse
    {
        Gate::authorize('entrar', $organizacion);

        Inquilino::entrar($organizacion);

        return redirect()->route('inicio')
            ->with('ok', "Ahora actuás dentro de «{$organizacion->nombre_organizacion}».");
    }

    public function salir(): RedirectResponse
    {
        Inquilino::salir();

        return redirect()->route('organizaciones.index')->with('ok', 'Saliste de la organización.');
    }
}
