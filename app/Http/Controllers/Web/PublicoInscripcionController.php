<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\ReglaDeNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\InscripcionPublicaRequest;
use App\Models\Sexo;
use App\Queries\CarteleraQuery;
use App\Services\CupoService;
use App\Services\InscripcionPublicaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * El formulario público de inscripción (RF-M6-03 y RF-M6-08).
 */
class PublicoInscripcionController extends Controller
{
    public function create(string $slug, int $evento, CarteleraQuery $consulta, CupoService $cupo): View
    {
        $evento = $consulta->eventoConocido($evento);

        return view('portal.inscripcion', [
            'evento' => $evento,
            'abierto' => $evento->admiteInscripciones(),
            'lleno' => $evento->admiteInscripciones() && ! $cupo->hayLugar($evento),
            'sexos' => Sexo::query()->orderBy('id_sexo')->pluck('nombre_sexo', 'id_sexo'),
        ]);
    }

    public function store(InscripcionPublicaRequest $request, string $slug, int $evento, CarteleraQuery $consulta, InscripcionPublicaService $servicio): RedirectResponse
    {
        $evento = $consulta->eventoConocido($evento);

        try {
            $inscripcion = $servicio->inscribir($request->attributes->get('organizacion'), $evento, $request->validated());
        } catch (ReglaDeNegocio $error) {
            return redirect()->route('portal.inscripcion.create', [$slug, $evento->id_evento])
                ->withInput()->with('aviso', $error->getMessage());
        }

        return redirect()->route('portal.consulta', [$slug, $inscripcion->codigo_qr])
            ->with('ok', 'Tu inscripción quedó registrada como '.$inscripcion->estado->nombre_estado_inscripcion.'. Guardá tu enlace antes de cerrar esta página.');
    }
}
