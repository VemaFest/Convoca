<?php

namespace App\Http\Controllers\Api;

use App\Enums\ResultadoEntrada;
use App\Http\Controllers\Controller;
use App\Http\Requests\Asistencia\BuscarAsistenteRequest;
use App\Http\Requests\Asistencia\EscanearRequest;
use App\Http\Requests\Asistencia\IndexAsistenciaRequest;
use App\Http\Resources\AsistenciaResource;
use App\Models\AsistenciaEvento;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Queries\AsistenciaQuery;
use App\Queries\InscripcionQuery;
use App\Services\AsistenciaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API de asistencia de la organización del token (ERS §6.6). Reutiliza la consulta, el servicio y los Form Requests
 * de la web.
 */
class AsistenciaController extends Controller
{
    /**
     * 201 si registró, 200 si ya estaba, 404 si el código no es de la organización y 422 en los demás rechazos. El
     * motivo va siempre en `resultado`.
     */
    public function escanear(EscanearRequest $request, AsistenciaService $asistencias, InscripcionQuery $inscripciones): JsonResponse
    {
        $pantalla = $request->filled('id_evento') ? Evento::findOrFail($request->integer('id_evento')) : null;
        $inscripcion = $request->filled('id_inscripcion')
            ? Inscripcion::find($request->integer('id_inscripcion'))
            : $asistencias->buscar($request->validated('codigo_qr'));
        $entrada = $asistencias->registrar($inscripcion, $pantalla);

        $datos = $entrada->inscripcion === null ? null : $inscripciones->conSaldo($entrada->inscripcion)->load(['participante', 'evento']);

        return response()->json([
            'resultado' => $entrada->resultado->value,
            'mensaje' => $entrada->mensaje ?? $entrada->resultado->titulo(),
            'aviso' => $entrada->aviso,
            'data' => $datos === null ? null : [
                'id_inscripcion' => $datos->id_inscripcion,
                'participante' => $datos->participante->nombreCompleto(),
                'id_evento' => $datos->id_evento,
                'evento' => $datos->evento->nombre_evento,
                'estado_pago' => $datos->estado_pago,
                'saldo' => $datos->saldo,
                'id_asistencia' => $entrada->asistencia?->getKey(),
                'fecha_hora_entrada' => $entrada->asistencia?->fecha_hora_entrada->toIso8601String(),
            ],
        ], match ($entrada->resultado) {
            ResultadoEntrada::Ok => Response::HTTP_CREATED,
            ResultadoEntrada::YaRegistrado => Response::HTTP_OK,
            ResultadoEntrada::NoEncontrado => Response::HTTP_NOT_FOUND,
            default => Response::HTTP_UNPROCESSABLE_ENTITY,
        });
    }

    /** Buscar por nombre o identidad cuando no hay gafete (RF-M4-11). */
    public function buscar(BuscarAsistenteRequest $request, AsistenciaQuery $consulta): AnonymousResourceCollection
    {
        return AsistenciaResource::collection($consulta->buscar($request->filtros(), $request->porPagina()));
    }

    public function index(IndexAsistenciaRequest $request, Evento $evento, AsistenciaQuery $consulta): AnonymousResourceCollection
    {
        return AsistenciaResource::collection($consulta->paginar($evento, $request->filtros(), $request->porPagina()));
    }

    public function totales(Evento $evento, AsistenciaQuery $consulta): JsonResponse
    {
        Gate::authorize('viewAny', AsistenciaEvento::class);
        $totales = $consulta->totales($evento);

        return response()->json(['data' => $totales + ['ausentes' => $totales['confirmadas'] - $totales['presentes']]]);
    }

    public function destroy(AsistenciaEvento $asistencia, AsistenciaService $asistencias): Response
    {
        Gate::authorize('delete', $asistencia);
        $asistencias->anular($asistencia);

        return response()->noContent();
    }
}
