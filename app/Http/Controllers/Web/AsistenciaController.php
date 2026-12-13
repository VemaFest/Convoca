<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AsistenciaEvento;
use App\Services\AsistenciaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Anular una entrada registrada por error (RF-M4-08).
 */
class AsistenciaController extends Controller
{
    public function eliminar(AsistenciaEvento $asistencia): View
    {
        Gate::authorize('delete', $asistencia);

        return view('asistencias.eliminar', ['asistencia' => $asistencia->load('inscripcion.participante')]);
    }

    public function destroy(AsistenciaEvento $asistencia, AsistenciaService $asistencias): RedirectResponse
    {
        Gate::authorize('delete', $asistencia);
        $asistencias->anular($asistencia);

        return redirect()->route('eventos.asistencia', $asistencia->inscripcion->id_evento)->with('ok', 'Entrada anulada.');
    }
}
