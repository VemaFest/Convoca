<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pago\IndexPagoRequest;
use App\Http\Requests\Pago\StorePagoRequest;
use App\Http\Resources\PagoResource;
use App\Models\Inscripcion;
use App\Models\Pago;
use App\Queries\PagoQuery;
use App\Services\PagoService;
use App\Services\ReciboService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * API de pagos de la organización del token (ERS §6.5). Reutiliza la consulta, los servicios y los Form Requests de
 * la web.
 */
class PagoController extends Controller
{
    public function index(IndexPagoRequest $request, Inscripcion $inscripcion, PagoQuery $consulta): AnonymousResourceCollection
    {
        return $this->coleccion($consulta->paginar($inscripcion, $request->filtros(), $request->porPagina()));
    }

    public function papelera(IndexPagoRequest $request, Inscripcion $inscripcion, PagoQuery $consulta): AnonymousResourceCollection
    {
        Gate::authorize('viewTrash', Pago::class);

        return $this->coleccion($consulta->paginarPapelera($inscripcion, $request->filtros(), $request->porPagina()));
    }

    public function store(StorePagoRequest $request, Inscripcion $inscripcion, PagoService $pagos): JsonResponse
    {
        $pago = $pagos->registrar($inscripcion, $request->validated(), $request->file('comprobante'));

        return (new PagoResource($pago))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Pago $pago): PagoResource
    {
        Gate::authorize('view', $pago);

        return new PagoResource($pago);
    }

    public function destroy(Pago $pago, PagoService $pagos): Response
    {
        Gate::authorize('delete', $pago);

        $pagos->anular($pago);

        return response()->noContent();
    }

    public function restaurar(Pago $pago, PagoService $pagos): PagoResource
    {
        Gate::authorize('restore', $pago);

        abort_unless($pago->trashed(), Response::HTTP_NOT_FOUND);

        $pagos->restaurar($pago);

        return new PagoResource($pago);
    }

    public function recibo(Pago $pago, ReciboService $recibos): Response
    {
        Gate::authorize('view', $pago);

        return $recibos->pdf($pago)->stream("recibo-{$pago->getKey()}.pdf");
    }

    public function comprobante(Request $request, Pago $pago, PagoService $pagos): StreamedResponse
    {
        Gate::authorize('view', $pago);

        return $pagos->comprobante($pago, $request->boolean('descargar'));
    }

    /**
     * @param  LengthAwarePaginator<int, Pago>  $pagos
     */
    private function coleccion(LengthAwarePaginator $pagos): AnonymousResourceCollection
    {
        $pagos->getCollection()->load('metodo');

        return PagoResource::collection($pagos);
    }
}
