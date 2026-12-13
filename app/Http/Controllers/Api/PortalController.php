<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\IndexCarteleraRequest;
use App\Http\Requests\Portal\InscripcionPublicaRequest;
use App\Http\Resources\PublicoEventoResource;
use App\Http\Resources\PublicoInscripcionResource;
use App\Queries\CarteleraQuery;
use App\Queries\ConsultaInscripcionQuery;
use App\Services\CupoService;
use App\Services\InscripcionPublicaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * La API pública del módulo 6 (ERS §6.8): sin token. Las mismas consultas y el mismo servicio que la web; la
 * organización la fija el middleware `portal`.
 */
class PortalController extends Controller
{
    public function eventos(IndexCarteleraRequest $request, CarteleraQuery $consulta): AnonymousResourceCollection
    {
        return PublicoEventoResource::collection($consulta->paginar($request->filtros(), $request->porPagina()));
    }

    public function evento(string $slug, int $evento, CarteleraQuery $consulta, CupoService $cupo): PublicoEventoResource
    {
        $evento = $consulta->evento($evento);

        return (new PublicoEventoResource($evento))->additional([
            'cupos_disponibles' => $cupo->disponibles($evento),
            'agenda' => $evento->actividades()->orderBy('fecha_hora_inicio')->orderBy('id_actividad')->get()
                ->map(fn ($actividad) => [
                    'titulo' => $actividad->titulo,
                    'expositor' => $actividad->expositor,
                    'lugar' => $actividad->lugar,
                    'fecha_hora_inicio' => $actividad->fecha_hora_inicio->format('Y-m-d H:i'),
                    'fecha_hora_fin' => $actividad->fecha_hora_fin->format('Y-m-d H:i'),
                ]),
        ]);
    }

    public function inscribir(InscripcionPublicaRequest $request, string $slug, int $evento, CarteleraQuery $consulta, InscripcionPublicaService $servicio, ConsultaInscripcionQuery $inscripciones): JsonResponse
    {
        $inscripcion = $servicio->inscribir($request->attributes->get('organizacion'), $consulta->eventoConocido($evento), $request->validated());

        return (new PublicoInscripcionResource($inscripciones->porCodigo($inscripcion->codigo_qr)))->response()->setStatusCode(201);
    }

    public function consulta(Request $request, string $codigo, ConsultaInscripcionQuery $consulta): JsonResponse
    {
        return (new PublicoInscripcionResource($consulta->porCodigo($codigo)))->response()
            ->header('Cache-Control', 'no-store, private');
    }
}
