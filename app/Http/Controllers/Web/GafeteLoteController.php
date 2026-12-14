<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gafete\GenerarGafetesRequest;
use App\Models\Evento;
use App\Queries\GafeteQuery;
use App\Services\GafetePdfService;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Los gafetes de un evento, varios por hoja (RF-M7-03). Sin JS: se elige, se ve cuántos son y se descarga. */
class GafeteLoteController extends Controller
{
    public function index(GenerarGafetesRequest $request, Evento $evento, GafeteQuery $consulta, GafetePdfService $gafetes): View
    {
        $gafetes->exigirEvento($evento);
        $total = $consulta->delEvento($evento, $request->filtro())->count();

        return view('gafetes.lote', [
            'evento' => $evento,
            'filtro' => $request->filtro(),
            'formato' => $request->formato(),
            'total' => $total,
            'partes' => (int) ceil($total / GafetePdfService::POR_ARCHIVO),
            'personas' => $personas = $consulta->personas($evento, $request->filtro())->count(),
            'partesRecepcion' => (int) ceil($personas / GafetePdfService::POR_ARCHIVO_RECEPCION),
        ]);
    }

    public function recepcion(GenerarGafetesRequest $request, Evento $evento, GafetePdfService $gafetes): Response
    {
        return $gafetes->recepcion($evento, $request->filtro(), $request->parte())
            ->download("gafetes-recepcion-{$evento->getKey()}-{$request->parte()}.pdf");
    }

    public function descargar(GenerarGafetesRequest $request, Evento $evento, GafetePdfService $gafetes): Response
    {
        return $gafetes->lote($evento, $request->filtro(), $request->formato(), $request->parte())
            ->download("gafetes-{$evento->getKey()}-{$request->parte()}.pdf");
    }
}
