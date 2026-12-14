<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripcion\CambiarEstadoInscripcionRequest;
use App\Http\Requests\Inscripcion\ExonerarInscripcionRequest;
use App\Http\Requests\Inscripcion\IndexInscripcionRequest;
use App\Http\Requests\Inscripcion\StoreInscripcionRequest;
use App\Http\Requests\Participante\IndexParticipanteRequest;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Participante;
use App\Models\Sexo;
use App\Queries\InscripcionQuery;
use App\Queries\ParticipanteQuery;
use App\Services\CupoService;
use App\Services\EstadoInscripcionService;
use App\Services\InscripcionService;
use App\Services\PagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Inscripciones (RF-M3-01). Se crean a través del evento (`/eventos/{evento}/inscripciones`); una ya creada tiene
 * su propia dirección (`/inscripciones/{inscripcion}`).
 */
class InscripcionController extends Controller
{
    public function index(IndexInscripcionRequest $request, Evento $evento, InscripcionQuery $consulta, CupoService $cupo): View
    {
        $datos = ['evento' => $evento, 'inscripciones' => $consulta->paginar($evento, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('inscripciones._tabla', $datos)
            : view('inscripciones.index', $datos + ['confirmados' => $cupo->confirmados($evento), 'enEspera' => $evento->inscripciones()->where('id_estado_inscripcion', EstadoInscripcion::LISTA_ESPERA)->count(), 'estados' => EstadoInscripcion::orderBy('id_estado_inscripcion')->pluck('nombre_estado_inscripcion', 'id_estado_inscripcion')]);
    }

    /**
     * Dos pasos, sin JS: primero se busca y elige al participante (un listado con su búsqueda y paginación, que
     * aguanta miles) y después se confirman los datos de la inscripción.
     */
    public function create(IndexParticipanteRequest $request, Evento $evento, ParticipanteQuery $consulta, InscripcionService $inscripciones, CupoService $cupo): View
    {
        Gate::authorize('create', Inscripcion::class);
        $inscripciones->exigirAbierto($evento);

        if ($request->filled('participante')) {
            return view('inscripciones.confirmar', ['evento' => $evento, 'participante' => Participante::findOrFail($request->integer('participante')), 'hayLugar' => $cupo->hayLugar($evento)]);
        }

        $datos = ['evento' => $evento, 'participantes' => $consulta->paginarSinInscripcion($evento, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('inscripciones._candidatos', $datos)
            : view('inscripciones.create', $datos + ['sexos' => Sexo::orderBy('id_sexo')->pluck('nombre_sexo', 'id_sexo')]);
    }

    public function store(StoreInscripcionRequest $request, Evento $evento, InscripcionService $inscripciones): RedirectResponse
    {
        $participante = Participante::findOrFail($request->validated('id_participante'));
        $inscripcion = $inscripciones->inscribir($evento, $participante, $request->validated());

        $respuesta = redirect()->route('inscripciones.show', $inscripcion)->with('ok', "{$participante->nombreCompleto()} quedó inscrito en «{$evento->nombre_evento}».");

        return $inscripcion->id_estado_inscripcion === EstadoInscripcion::LISTA_ESPERA
            ? $respuesta->with('aviso', 'El cupo está lleno: quedó en Lista de espera.')
            : $respuesta;
    }

    public function show(Inscripcion $inscripcion, InscripcionQuery $consulta, EstadoInscripcionService $estados, PagoService $pagos): View
    {
        Gate::authorize('view', $inscripcion);
        $inscripcion = $consulta->conSaldo($inscripcion)->load(['evento.estado', 'participante', 'estado']);

        return view('inscripciones.show', ['inscripcion' => $inscripcion, 'acciones' => $estados->acciones($inscripcion), 'cobrable' => $pagos->admiteCobro($inscripcion, $inscripcion->evento)]);
    }

    public function estado(CambiarEstadoInscripcionRequest $request, Inscripcion $inscripcion, EstadoInscripcionService $estados): RedirectResponse
    {
        $aviso = $estados->cambiar($inscripcion, $request->integer('estado'));

        // Se vuelve a donde se apretó el botón (el detalle o el listado).
        $respuesta = back(fallback: route('inscripciones.show', $inscripcion));

        return $aviso === null
            ? $respuesta->with('ok', "{$inscripcion->participante->nombreCompleto()}: inscripción {$inscripcion->estado->nombre_estado_inscripcion}.")
            : $respuesta->with('aviso', $aviso);
    }

    public function formularioExonerar(Inscripcion $inscripcion, InscripcionService $inscripciones): View
    {
        Gate::authorize('exonerar', $inscripcion);
        $inscripciones->exigirExonerable($inscripcion);

        return view('inscripciones.exonerar', ['inscripcion' => $inscripcion]);
    }

    public function exonerar(ExonerarInscripcionRequest $request, Inscripcion $inscripcion, InscripcionService $inscripciones): RedirectResponse
    {
        $inscripciones->exonerar($inscripcion, $request->validated('observaciones'));

        return redirect()->route('inscripciones.show', $inscripcion)->with('ok', "{$inscripcion->participante->nombreCompleto()} quedó exonerado.");
    }

    public function eliminar(Inscripcion $inscripcion, InscripcionService $inscripciones): View
    {
        Gate::authorize('delete', $inscripcion);
        $inscripciones->exigirEliminable($inscripcion);

        return view('inscripciones.eliminar', ['inscripcion' => $inscripcion]);
    }

    public function destroy(Inscripcion $inscripcion, InscripcionService $inscripciones): RedirectResponse
    {
        Gate::authorize('delete', $inscripcion);
        $inscripciones->eliminar($inscripcion);

        return redirect()->route('eventos.inscripciones.index', $inscripcion->id_evento)->with('ok', "Inscripción de {$inscripcion->participante->nombreCompleto()} enviada a la papelera.");
    }

    public function papelera(IndexInscripcionRequest $request, Evento $evento, InscripcionQuery $consulta): View
    {
        Gate::authorize('viewTrash', Inscripcion::class);
        $datos = ['evento' => $evento, 'inscripciones' => $consulta->paginarPapelera($evento, $request->filtros(), $request->porPagina())];

        return $request->ajax()
            ? view('inscripciones._tabla_papelera', $datos)
            : view('inscripciones.papelera', $datos + ['estados' => EstadoInscripcion::orderBy('id_estado_inscripcion')->pluck('nombre_estado_inscripcion', 'id_estado_inscripcion')]);
    }

    public function restaurar(Inscripcion $inscripcion, InscripcionService $inscripciones): RedirectResponse
    {
        Gate::authorize('restore', $inscripcion);
        $destino = redirect()->route('eventos.inscripciones.index', $inscripcion->id_evento);

        if (! $inscripcion->trashed()) {
            return $destino->with('aviso', 'Esa inscripción no estaba en la papelera.');
        }

        $aviso = $inscripciones->restaurar($inscripcion);

        return $aviso === null
            ? $destino->with('ok', "Inscripción de {$inscripcion->participante->nombreCompleto()} restaurada.")
            : $destino->with('aviso', $aviso);
    }
}
