<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pago\IndexPagoRequest;
use App\Http\Requests\Pago\StorePagoRequest;
use App\Models\Inscripcion;
use App\Models\MetodoPago;
use App\Models\Pago;
use App\Queries\InscripcionQuery;
use App\Queries\PagoQuery;
use App\Services\PagoService;
use App\Services\ReciboService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pagos manuales (RF-M3-14). Se registran bajo la inscripción; después cada uno tiene su dirección.
 */
class PagoController extends Controller
{
    public function index(IndexPagoRequest $request, Inscripcion $inscripcion, PagoQuery $consulta, InscripcionQuery $inscripciones, PagoService $servicio): View
    {
        $datos = ['inscripcion' => $inscripcion, 'pagos' => $consulta->paginar($inscripcion, $request->filtros(), $request->porPagina())];

        // Petición AJAX del listado dinámico: solo la parcial.
        return $request->ajax()
            ? view('pagos._tabla', $datos)
            : view('pagos.index', [
                'inscripcion' => $inscripciones->conSaldo($inscripcion)->load(['participante', 'evento']),
                'cobrable' => $servicio->admiteCobro($inscripcion, $inscripcion->evento),
                'metodos' => $this->metodos(),
            ] + $datos);
    }

    public function create(Inscripcion $inscripcion, PagoService $pagos, InscripcionQuery $inscripciones): View
    {
        Gate::authorize('create', Pago::class);
        $pagos->exigirCobrable($inscripcion, $inscripcion->evento);

        return view('pagos.create', [
            'inscripcion' => $inscripcion->load(['participante', 'evento']),
            'saldo' => $inscripciones->conSaldo($inscripcion)->saldo,
            'metodos' => $this->metodos(),
        ]);
    }

    public function store(StorePagoRequest $request, Inscripcion $inscripcion, PagoService $pagos): RedirectResponse
    {
        $pago = $pagos->registrar($inscripcion, $request->validated(), $request->file('comprobante'));

        return redirect()->route('inscripciones.pagos.index', $inscripcion)->with('ok', 'Pago de L '.number_format((float) $pago->monto, 2).' registrado.');
    }

    /** Un pago anulado no tiene recibo: el enlace del modelo no lo encuentra. */
    public function recibo(Pago $pago, ReciboService $recibos): Response
    {
        Gate::authorize('view', $pago);

        return $recibos->pdf($pago)->stream("recibo-{$pago->getKey()}.pdf");
    }

    public function anular(Pago $pago): View
    {
        Gate::authorize('delete', $pago);

        return view('pagos.anular', ['pago' => $pago]);
    }

    public function destroy(Pago $pago, PagoService $pagos): RedirectResponse
    {
        Gate::authorize('delete', $pago);
        $pagos->anular($pago);

        return redirect()->route('inscripciones.pagos.index', $pago->id_inscripcion)->with('ok', 'Pago anulado.');
    }

    public function papelera(IndexPagoRequest $request, Inscripcion $inscripcion, PagoQuery $consulta): View
    {
        Gate::authorize('viewTrash', Pago::class);
        $datos = ['inscripcion' => $inscripcion, 'pagos' => $consulta->paginarPapelera($inscripcion, $request->filtros(), $request->porPagina())];

        return $request->ajax()
            ? view('pagos._tabla_papelera', $datos)
            : view('pagos.papelera', ['metodos' => $this->metodos()] + $datos);
    }

    public function restaurar(Pago $pago, PagoService $pagos): RedirectResponse
    {
        Gate::authorize('restore', $pago);
        $destino = redirect()->route('inscripciones.pagos.index', $pago->id_inscripcion);

        if (! $pago->trashed()) {
            return $destino->with('aviso', 'Ese pago no estaba anulado.');
        }

        $pagos->restaurar($pago);

        return $destino->with('ok', 'Pago restaurado.');
    }

    /**
     * El archivo solo sale por acá (RNF-12): la inscripción ajena ya dio 404 en el enlace del modelo y la policy
     * decide quién lo ve. Se muestra en el navegador; con `?descargar=1` se baja.
     */
    public function comprobante(Request $request, Pago $pago): StreamedResponse
    {
        // El de un pago anulado está en la papelera: lo ve quien ve la papelera.
        $pago->trashed() ? Gate::authorize('viewTrash', Pago::class) : Gate::authorize('view', $pago);

        $disco = Storage::disk(PagoService::DISCO);
        $ruta = $pago->comprobante_path;
        abort_if($ruta === null || ! $disco->exists($ruta), 404);

        $nombre = "comprobante-{$pago->getKey()}.".pathinfo($ruta, PATHINFO_EXTENSION);
        $cabeceras = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        return $request->boolean('descargar') ? $disco->download($ruta, $nombre, $cabeceras) : $disco->response($ruta, $nombre, $cabeceras);
    }

    /**
     * @return Collection<int, string>
     */
    private function metodos(): Collection
    {
        return MetodoPago::orderBy('id_metodo_pago')->pluck('nombre_metodo_pago', 'id_metodo_pago');
    }
}
