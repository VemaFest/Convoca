<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripcion\CambiarEstadoInscripcionRequest;
use App\Http\Requests\Inscripcion\ExonerarInscripcionRequest;
use App\Http\Requests\Inscripcion\IndexInscripcionRequest;
use App\Http\Requests\Inscripcion\StoreInscripcionRequest;
use App\Http\Resources\InscripcionResource;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Participante;
use App\Queries\InscripcionQuery;
use App\Services\EstadoInscripcionService;
use App\Services\InscripcionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

/**
 * API de inscripciones de la organización del token (ERS §6.5). Reutiliza la consulta, los servicios y los Form
 * Requests de la web. Cuando una regla deja la inscripción en un estado distinto del pedido, la respuesta lo dice en
 * `aviso` (RN-38).
 */
class InscripcionController extends Controller
{
    public function __construct(private InscripcionQuery $consulta) {}

    public function index(IndexInscripcionRequest $request, Evento $evento): AnonymousResourceCollection
    {
        return $this->coleccion($this->consulta->paginar($evento, $request->filtros(), $request->porPagina()));
    }

    /** La cola, en el orden en que se inscribieron (RF-M3-08). */
    public function listaEspera(IndexInscripcionRequest $request, Evento $evento): AnonymousResourceCollection
    {
        $filtros = ['estado' => (string) EstadoInscripcion::LISTA_ESPERA] + $request->filtros();

        return $this->coleccion($this->consulta->paginar($evento, $filtros, $request->porPagina()));
    }

    public function papelera(IndexInscripcionRequest $request, Evento $evento): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', Inscripcion::class);

        return $this->coleccion($this->consulta->paginarPapelera($evento, $request->filtros(), $request->porPagina()));
    }

    public function show(Inscripcion $inscripcion): InscripcionResource
    {
        Gate::authorize('view', $inscripcion);

        return $this->recurso($inscripcion);
    }

    public function saldo(Inscripcion $inscripcion): JsonResponse
    {
        Gate::authorize('view', $inscripcion);
        $conSaldo = $this->consulta->conSaldo($inscripcion);

        return response()->json(['data' => $conSaldo->only(['id_inscripcion', 'monto', 'total_pagado', 'saldo', 'estado_pago'])]);
    }

    public function store(StoreInscripcionRequest $request, InscripcionService $inscripciones): JsonResponse
    {
        $inscripcion = $inscripciones->inscribir(
            Evento::findOrFail($request->validated('id_evento')),
            Participante::findOrFail($request->validated('id_participante')),
            $request->validated(),
        );
        $aviso = $inscripcion->id_estado_inscripcion === EstadoInscripcion::LISTA_ESPERA ? 'El cupo está lleno: quedó en Lista de espera.' : null;

        return $this->recurso($inscripcion, $aviso)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function estado(CambiarEstadoInscripcionRequest $request, Inscripcion $inscripcion, EstadoInscripcionService $estados): InscripcionResource
    {
        return $this->recurso($inscripcion, $estados->cambiar($inscripcion, $request->integer('estado')));
    }

    public function promover(Inscripcion $inscripcion, EstadoInscripcionService $estados): InscripcionResource
    {
        Gate::authorize('cambiarEstado', $inscripcion);

        return $this->recurso($inscripcion, $estados->promover($inscripcion));
    }

    public function exonerar(ExonerarInscripcionRequest $request, Inscripcion $inscripcion, InscripcionService $inscripciones): InscripcionResource
    {
        $inscripciones->exonerar($inscripcion, $request->validated('observaciones'));

        return $this->recurso($inscripcion);
    }

    public function destroy(Inscripcion $inscripcion, InscripcionService $inscripciones): Response
    {
        Gate::authorize('delete', $inscripcion);

        $inscripciones->eliminar($inscripcion);

        return response()->noContent();
    }

    public function restaurar(Inscripcion $inscripcion, InscripcionService $inscripciones): InscripcionResource
    {
        Gate::authorize('restore', $inscripcion);

        abort_unless($inscripcion->trashed(), Response::HTTP_NOT_FOUND);

        return $this->recurso($inscripcion, $inscripciones->restaurar($inscripcion));
    }

    private function recurso(Inscripcion $inscripcion, ?string $aviso = null): InscripcionResource
    {
        $recurso = new InscripcionResource($this->consulta->conSaldo($inscripcion)->load(['participante', 'estado']));

        return $aviso === null ? $recurso : $recurso->additional(['aviso' => $aviso]);
    }

    /**
     * @param  LengthAwarePaginator<int, Inscripcion>  $inscripciones
     */
    private function coleccion(LengthAwarePaginator $inscripciones): AnonymousResourceCollection
    {
        $inscripciones->getCollection()->load(['participante', 'estado']);

        return InscripcionResource::collection($inscripciones);
    }
}
