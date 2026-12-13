<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evento\StoreEventoRequest;
use App\Models\Evento;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Services\EventoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Eventos de la organización en la que se actúa (`/eventos`). Va bajo el middleware `inquilino`: sin
 * organización no hay pantalla. Un evento de otra organización responde 404.
 */
class EventoController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Evento::class);

        return view('eventos.create', ['evento' => new Evento] + $this->opciones());
    }

    public function store(StoreEventoRequest $request, EventoService $eventos): RedirectResponse
    {
        $evento = $eventos->crear($request->datos(), $request->file('logo'));

        return redirect()->route('eventos.create')->with('ok', "Evento «{$evento->nombre_evento}» creado en Borrador.");
    }

    /**
     * Lo que ofrecen los selectores del formulario: solo lo activo de la organización (RF-M1-07).
     *
     * @return array<string, mixed>
     */
    private function opciones(): array
    {
        return [
            'tipos' => TipoEvento::query()->orderBy('nombre_tipo_evento')->pluck('nombre_tipo_evento', 'id_tipo_evento'),
            'sedes' => Sede::query()->orderBy('nombre_sede')->pluck('nombre_sede', 'id_sede'),
        ];
    }
}
