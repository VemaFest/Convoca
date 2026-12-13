<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comite\IndexAvanceRequest;
use App\Http\Resources\AvanceComiteResource;
use App\Models\Evento;
use App\Services\ComiteAvanceService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TableroComiteController extends Controller
{
    public function avance(IndexAvanceRequest $request, Evento $evento, ComiteAvanceService $avance): AnonymousResourceCollection
    {
        return AvanceComiteResource::collection($avance->paginar($evento, $request->filtros(), $request->porPagina()));
    }
}
