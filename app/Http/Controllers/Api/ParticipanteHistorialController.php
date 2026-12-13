<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participante\IndexHistorialRequest;
use App\Http\Resources\HistorialResource;
use App\Models\Participante;
use App\Queries\InscripcionQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Historial de eventos de un participante (RF-M2-06). */
class ParticipanteHistorialController extends Controller
{
    public function index(IndexHistorialRequest $request, Participante $participante, InscripcionQuery $consulta): AnonymousResourceCollection
    {
        return HistorialResource::collection($consulta->historial($participante, $request->filtros(), $request->porPagina()));
    }
}
