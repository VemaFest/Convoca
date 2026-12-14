<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ReglaDeNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Informe\FiltroInformeRequest;
use App\Services\InformeExportService;
use App\Services\Informes\Informe;
use App\Services\Informes\Informes;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Los informes por la API: las filas en JSON, o el archivo si se pide `formato`. */
class InformeController extends Controller
{
    public function __invoke(FiltroInformeRequest $request, InformeExportService $export): Response
    {
        /** @var Informe $informe */
        $informe = app(Informes::CLASES[$request->route('informe')]);
        Gate::authorize($informe->permiso());
        $filtros = $request->filtros();

        if ($request->formato() !== null) {
            return $export->exportar($informe, $filtros, $request->formato());
        }

        $consulta = $informe->consulta($filtros) ?? throw new ReglaDeNegocio('Elegí un evento.');
        $pagina = $consulta->paginate($request->porPagina());

        return response()->json([
            'titulo' => $informe->titulo(),
            'filtros' => (object) $informe->descripcion($filtros),
            'columnas' => $informe->columnas(),
            'data' => $pagina->getCollection()->map(fn ($registro) => array_combine($informe->columnas(), $informe->fila($registro)))->all(),
            'totales' => (object) $informe->totales($filtros),
            'meta' => ['total' => $pagina->total(), 'per_page' => $pagina->perPage(), 'current_page' => $pagina->currentPage(), 'last_page' => $pagina->lastPage()],
        ]);
    }
}
