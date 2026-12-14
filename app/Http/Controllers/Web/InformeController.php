<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Informe\FiltroInformeRequest;
use App\Services\InformeExportService;
use App\Services\Informes\Informe;
use App\Services\Informes\Informes;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** La pantalla y la descarga de cada informe. Cuál es lo dice la ruta. */
class InformeController extends Controller
{
    public function __invoke(FiltroInformeRequest $request, InformeExportService $export): View|Response
    {
        $clave = $request->route('informe');
        /** @var Informe $informe */
        $informe = app(Informes::CLASES[$clave]);
        Gate::authorize($informe->permiso());
        $filtros = $request->filtros();

        if ($request->formato() !== null) {
            return $export->exportar($informe, $filtros, $request->formato());
        }

        $consulta = $informe->consulta($filtros);

        return view($request->ajax() ? 'informes._tabla' : 'informes.index', [
            'informe' => $informe,
            'clave' => $clave,
            'campos' => $request->ajax() ? [] : $informe->campos($filtros),
            'registros' => $consulta?->paginate($request->porPagina())->withQueryString(),
            'totales' => $consulta === null ? [] : $informe->totales($filtros),
        ]);
    }
}
