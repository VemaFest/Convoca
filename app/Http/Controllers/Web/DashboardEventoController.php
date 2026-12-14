<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Evento;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** El panel de un evento (RF-M8-02). Que el evento sea de la organización lo asegura su scope. */
class DashboardEventoController extends Controller
{
    public function __invoke(Evento $evento, DashboardService $panel): View
    {
        Gate::authorize('ver-panel');

        return view('panel.evento', $panel->evento($evento));
    }
}
