<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pago\StorePagoRequest;
use App\Models\Inscripcion;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Queries\InscripcionQuery;
use App\Services\PagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pagos manuales (RF-M3-14). Se registran bajo la inscripción; después cada uno tiene su dirección.
 */
class PagoController extends Controller
{
    public function create(Inscripcion $inscripcion, PagoService $pagos, InscripcionQuery $inscripciones): View
    {
        Gate::authorize('create', Pago::class);
        $pagos->exigirCobrable($inscripcion, $inscripcion->evento);

        return view('pagos.create', [
            'inscripcion' => $inscripcion->load(['participante', 'evento']),
            'saldo' => $inscripciones->conSaldo($inscripcion)->saldo,
            'metodos' => MetodoPago::orderBy('id_metodo_pago')->pluck('nombre_metodo_pago', 'id_metodo_pago'),
        ]);
    }

    public function store(StorePagoRequest $request, Inscripcion $inscripcion, PagoService $pagos): RedirectResponse
    {
        $pago = $pagos->registrar($inscripcion, $request->validated(), $request->file('comprobante'));

        return redirect()->route('inscripciones.show', $inscripcion)->with('ok', 'Pago de L '.number_format((float) $pago->monto, 2).' registrado.');
    }

    /**
     * El archivo solo sale por acá (RNF-12): la inscripción ajena ya dio 404 en el enlace del modelo y la policy
     * decide quién lo ve. Se muestra en el navegador; con `?descargar=1` se baja.
     */
    public function comprobante(Request $request, Pago $pago): StreamedResponse
    {
        Gate::authorize('view', $pago);

        $disco = Storage::disk(PagoService::DISCO);
        $ruta = $pago->comprobante_path;
        abort_if($ruta === null || ! $disco->exists($ruta), 404);

        $nombre = "comprobante-{$pago->getKey()}.".pathinfo($ruta, PATHINFO_EXTENSION);
        $cabeceras = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        return $request->boolean('descargar') ? $disco->download($ruta, $nombre, $cabeceras) : $disco->response($ruta, $nombre, $cabeceras);
    }
}
