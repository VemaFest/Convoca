<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Evento\IndexEventoRequest;
use App\Http\Requests\Evento\StoreEventoRequest;
use App\Http\Requests\Evento\UpdateEventoRequest;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Queries\EventoQuery;
use App\Services\EventoEstadoService;
use App\Services\EventoService;
use App\Services\LimiteDelPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Eventos de la organización en la que se actúa (`/eventos`). Va bajo el middleware `inquilino`: sin
 * organización no hay pantalla. Un evento de otra organización responde 404.
 */
class EventoController extends Controller
{
    public function index(IndexEventoRequest $request, EventoQuery $consulta): View
    {
        $eventos = $consulta->paginar($request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('eventos._tabla', ['eventos' => $eventos]);
        }

        return view('eventos.index', [
            'eventos' => $eventos,
            'estados' => EstadoEvento::query()->orderBy('id_estado_evento')->pluck('nombre_estado_evento', 'id_estado_evento'),
            'tipos' => $this->opciones()['tipos'],
        ]);
    }

    public function confirmarDuplicado(Evento $evento): View
    {
        Gate::authorize('duplicar', $evento);

        return view('eventos.duplicar', ['evento' => $evento]);
    }

    public function duplicar(Evento $evento, EventoService $eventos): RedirectResponse
    {
        Gate::authorize('duplicar', $evento);

        $copia = $eventos->duplicar($evento);

        return redirect()->route('eventos.show', $copia)->with('ok', "Evento duplicado como «{$copia->nombre_evento}», en Borrador. Revisá las fechas.");
    }

    public function papelera(IndexEventoRequest $request, EventoQuery $consulta): View
    {
        Gate::authorize('viewTrash', Evento::class);

        $eventos = $consulta->paginarPapelera($request->filtros(), $request->porPagina());

        if ($request->ajax()) {
            return view('eventos._tabla_papelera', ['eventos' => $eventos]);
        }

        return view('eventos.papelera', ['eventos' => $eventos, 'estados' => collect(), 'tipos' => $this->opciones()['tipos']]);
    }

    public function show(Evento $evento, EventoEstadoService $estados): View
    {
        Gate::authorize('view', $evento);

        return view('eventos.show', ['evento' => $evento->load(['tipoEvento', 'sede', 'estado']), 'siguientes' => $estados->siguientes($evento)]);
    }

    public function create(LimiteDelPlan $limite): View
    {
        Gate::authorize('create', Evento::class);

        // Se avisa antes de llenar el formulario; quien lo hace cumplir es el servicio al guardar.
        return view('eventos.create', ['evento' => new Evento, 'avisoDelPlan' => $limite->avisoDeEventos()] + $this->opciones());
    }

    public function store(StoreEventoRequest $request, EventoService $eventos): RedirectResponse
    {
        $evento = $eventos->crear($request->datos(), $request->file('logo'));

        return redirect()->route('eventos.index')->with('ok', "Evento «{$evento->nombre_evento}» creado en Borrador.");
    }

    public function edit(Evento $evento, EventoService $eventos): View
    {
        Gate::authorize('update', $evento);
        $eventos->exigirEditable($evento);

        return view('eventos.edit', ['evento' => $evento] + $this->opciones());
    }

    public function update(UpdateEventoRequest $request, Evento $evento, EventoService $eventos): RedirectResponse
    {
        $eventos->actualizar($evento, $request->datos(), $request->file('logo'), $request->boolean('quitar_logo'));

        return redirect()->route('eventos.index')->with('ok', "Evento «{$evento->nombre_evento}» actualizado.");
    }

    public function eliminar(Evento $evento): View
    {
        Gate::authorize('delete', $evento);

        return view('eventos.eliminar', ['evento' => $evento]);
    }

    public function destroy(Evento $evento, EventoService $eventos): RedirectResponse
    {
        Gate::authorize('delete', $evento);

        $eventos->eliminar($evento);

        return redirect()->route('eventos.index')
            ->with('ok', "Evento «{$evento->nombre_evento}» enviado a la papelera. Podés restaurarlo desde ahí.");
    }

    public function restaurar(Evento $evento, EventoService $eventos): RedirectResponse
    {
        Gate::authorize('restore', $evento);

        if (! $evento->trashed()) {
            return redirect()->route('eventos.index')->with('aviso', 'Ese evento ya estaba activo.');
        }

        $eventos->restaurar($evento);

        return redirect()->route('eventos.index')->with('ok', "Evento «{$evento->nombre_evento}» restaurado.");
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
