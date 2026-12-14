<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gafete\FormatoGafeteRequest;
use App\Http\Requests\Gafete\GenerarGafetesRequest;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Services\GafetePdfService;
use App\Services\RegenerarQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Los gafetes por la API: los PDF y el cambio de código. El token no sale en ninguna respuesta (RN-45). */
class GafeteController extends Controller
{
    public function show(FormatoGafeteRequest $request, Inscripcion $inscripcion, GafetePdfService $gafetes): Response
    {
        Gate::authorize('gafete', $inscripcion);
        $gafetes->exigirDisponible($inscripcion);

        return $gafetes->individual($inscripcion, $request->formato())->download("gafete-{$inscripcion->getKey()}.pdf");
    }

    /** Un archivo trae hasta `GafetePdfService::POR_ARCHIVO` gafetes; el resto se pide con `parte`. */
    public function lote(GenerarGafetesRequest $request, Evento $evento, GafetePdfService $gafetes): Response
    {
        return $gafetes->lote($evento, $request->filtro(), $request->formato(), $request->parte())
            ->download("gafetes-{$evento->getKey()}-{$request->parte()}.pdf");
    }

    public function regenerar(Inscripcion $inscripcion, RegenerarQrService $regeneracion): JsonResponse
    {
        Gate::authorize('regenerarQr', $inscripcion);
        $regeneracion->regenerar($inscripcion);

        return response()->json(['message' => 'Se generó un código nuevo: el gafete anterior ya no sirve.']);
    }
}
