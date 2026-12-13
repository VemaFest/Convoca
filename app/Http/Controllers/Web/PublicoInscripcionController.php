<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Sexo;
use App\Queries\CarteleraQuery;
use App\Services\CupoService;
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
}
