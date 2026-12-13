<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tarea\CambiarEstadoTareaRequest;
use App\Http\Requests\Tarea\IndexMisTareasRequest;
use App\Models\TareaComite;
use App\Queries\TareaQuery;
use App\Services\ComiteService;
use App\Services\TareaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * El estado de las tareas (RF-M5-07) y «Mis tareas», donde el responsable cambia las suyas (RF-M5-08).
 */
class TareaEstadoController extends Controller
{
    public function mias(IndexMisTareasRequest $request, TareaQuery $consulta): View
    {
        $datos = ['tareas' => $consulta->paginarDe($request->user()->id_participante, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return view($request->ajax() ? 'tareas._tabla' : 'tareas.mias', $datos);
    }

    /** Cancelar no se deshace: se confirma antes. */
    public function confirmarCancelacion(TareaComite $tarea, ComiteService $comites): View
    {
        Gate::authorize('cambiarEstado', $tarea);
        $comites->exigirEditable($tarea->comite->evento);

        return view('tareas.cancelar', ['tarea' => $tarea, 'volver' => $this->volver($tarea)]);
    }

    public function update(CambiarEstadoTareaRequest $request, TareaComite $tarea, TareaService $tareas): RedirectResponse
    {
        $tarea = $tareas->cambiarEstado($tarea, (int) $request->validated('id_estado_tarea'), $request->soloResponsable());

        return redirect($this->volver($tarea))->with('ok', "Tarea «{$tarea->titulo}»: {$tarea->estado->nombre_estado_tarea}.");
    }

    /**
     * Al tablero del comité quien lo puede ver; si no, a sus propias tareas.
     */
    private function volver(TareaComite $tarea): string
    {
        return Gate::allows('viewAny', TareaComite::class) ? route('comites.tareas.index', $tarea->id_comite) : route('mis-tareas');
    }
}
