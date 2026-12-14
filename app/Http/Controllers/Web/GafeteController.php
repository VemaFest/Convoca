<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gafete\FormatoGafeteRequest;
use App\Models\Inscripcion;
use App\Services\EnviarGafeteService;
use App\Services\GafetePdfService;
use App\Services\RegenerarQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** El gafete de una inscripción, desde el panel (RF-M7-01). */
class GafeteController extends Controller
{
    public function show(FormatoGafeteRequest $request, Inscripcion $inscripcion, GafetePdfService $gafetes): Response
    {
        Gate::authorize('gafete', $inscripcion);
        $gafetes->exigirDisponible($inscripcion);

        return $gafetes->individual($inscripcion, $request->formato())->stream("gafete-{$inscripcion->getKey()}.pdf");
    }

    public function recepcion(Inscripcion $inscripcion, GafetePdfService $gafetes): Response
    {
        Gate::authorize('gafete', $inscripcion);
        $gafetes->exigirDisponible($inscripcion);

        return $gafetes->recepcionDe($inscripcion)->stream("gafete-recepcion-{$inscripcion->getKey()}.pdf");
    }

    public function enviar(Inscripcion $inscripcion, EnviarGafeteService $envio): RedirectResponse
    {
        Gate::authorize('gafete', $inscripcion);
        $envio->enviar($inscripcion);

        return redirect()->route('inscripciones.show', $inscripcion)
            ->with('ok', "Se envió la entrada a {$inscripcion->participante->correo_electronico}.");
    }

    public function confirmarRegeneracion(Inscripcion $inscripcion, RegenerarQrService $regeneracion): View
    {
        Gate::authorize('regenerarQr', $inscripcion);
        $regeneracion->exigirRegenerable($inscripcion);

        return view('gafetes.regenerar', ['inscripcion' => $inscripcion]);
    }

    public function regenerar(Inscripcion $inscripcion, RegenerarQrService $regeneracion): RedirectResponse
    {
        Gate::authorize('regenerarQr', $inscripcion);
        $regeneracion->regenerar($inscripcion);

        return redirect()->route('inscripciones.show', $inscripcion)
            ->with('ok', 'Se generó un código nuevo: el anterior ya no sirve. Volvé a enviar la entrada por correo.');
    }
}
