<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gafete\FormatoGafeteRequest;
use App\Models\Inscripcion;
use App\Services\GafetePdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** El gafete de una inscripción, desde el panel (RF-M7-01). */
class GafeteController extends Controller
{
    public function show(FormatoGafeteRequest $request, Inscripcion $inscripcion, GafetePdfService $gafetes): Response
    {
        Gate::authorize('gafete', $inscripcion);
        $gafetes->exigirDisponible($inscripcion);

        return $gafetes->individual($inscripcion, $request->formato())->stream("gafete-{$inscripcion->getKey()}.pdf");
    }
}
