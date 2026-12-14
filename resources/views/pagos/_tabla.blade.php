@if ($pagos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'metodo', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún pago coincide con la búsqueda</p>
            <a href="{{ route('inscripciones.pagos.index', $inscripcion) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay pagos</p>
            <p class="mt-1 text-ink-muted">Los abonos que registres aparecen acá.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Pagos de la inscripción</caption>
            <thead>
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col" class="num">Monto</th>
                    <th scope="col" class="hidden md:table-cell">Método</th>
                    <th scope="col" class="hidden lg:table-cell">Referencia</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pagos as $pago)
                    <tr>
                        <td><div class="cell-title">{{ $pago->fecha_pago->format('d/m/Y') }}</div></td>
                        <td class="num" data-label="Monto">L {{ number_format((float) $pago->monto, 2) }}</td>
                        <td class="hidden md:table-cell">{{ $pago->metodo->nombre_metodo_pago }}</td>
                        <td class="hidden lg:table-cell {{ $pago->referencia === null ? 'cell-empty' : '' }}">{{ $pago->referencia ?? 'Sin referencia' }}</td>
                        <td class="cell-actions">
                            <a href="{{ route('pagos.recibo', $pago) }}" class="btn-link">Recibo</a>
                            @can('delete', $pago)
                                <a href="{{ route('pagos.anular', $pago) }}" class="btn-link" data-dialogo>Anular<span class="sr-only"> el pago del {{ $pago->fecha_pago->format('d/m/Y') }}</span></a>
                            @endcan
                            @if ($pago->comprobante_path !== null)
                                <a href="{{ route('pagos.comprobante', $pago) }}" class="btn-link">Comprobante</a>
                                <a href="{{ route('pagos.comprobante', ['pago' => $pago, 'descargar' => 1]) }}" class="btn-link">Descargar</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $pagos->firstItem() }}–{{ $pagos->lastItem() }} de {{ $pagos->total() }}
        </p>
        {{ $pagos->withQueryString()->links() }}
    </div>
@endif
