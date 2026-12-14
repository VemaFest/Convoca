<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Support\Inquilino;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * La primera pantalla. Según quién entra: el panel de la plataforma (Superadministrador fuera de una organización),
 * el panel de la organización, o solo el saludo para quien no lo ve (Registro de entrada, Participante).
 */
class InicioController extends Controller
{
    public function __invoke(Request $request, DashboardService $panel): View
    {
        if ($request->user()->esSuperadministrador() && Inquilino::id() === null) {
            return view('panel.plataforma', $panel->plataforma());
        }

        if (Gate::allows('ver-panel')) {
            return view('panel.organizacion', $panel->organizacion($request->integer('evento') ?: null));
        }

        return view('inicio');
    }
}
