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

        // Sin mensaje: el aviso permanente del layout ya confirma que se está actuando dentro de la organización.
        return redirect()->route('inicio');
    }

    public function salir(): RedirectResponse
    {
        Inquilino::salir();

        return redirect()->route('organizaciones.index')->with('ok', 'Saliste de la organización.');
    }
}
