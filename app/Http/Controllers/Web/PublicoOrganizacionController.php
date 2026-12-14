<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\IndexCarteleraRequest;
use App\Queries\CarteleraQuery;
use Illuminate\View\View;

/**
 * La página pública de una organización (RF-M6-01). Sin sesión: quién es la organización lo resolvió el
 * middleware `portal`.
 */
class PublicoOrganizacionController extends Controller
{
    public function cartelera(IndexCarteleraRequest $request, CarteleraQuery $consulta): View
    {
        $eventos = $consulta->paginar($request->filtros(), $request->porPagina());

        // Petición AJAX del listado dinámico: solo la parcial. Sin JS, la página completa.
        if ($request->ajax()) {
            return view('portal._eventos', ['eventos' => $eventos]);
        }

        return view('portal.cartelera', ['eventos' => $eventos, 'tipos' => $consulta->tipos()]);
    }
}
