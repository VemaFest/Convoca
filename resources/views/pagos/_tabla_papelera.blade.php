@if ($pagos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'metodo', 'desde', 'hasta']))
            <p class="text-base font-semibold">Nada de la papelera coincide con la búsqueda</p>
            <a href="{{ route('inscripciones.pagos.papelera', $inscripcion) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">No hay pagos anulados</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Pagos anulados de la inscripción</caption>
            <thead>
                <tr>
                    <th scope="col">Fecha del pago</th>
                    <th scope="col" class="num">Monto</th>
                    <th scope="col" class="hidden md:table-cell">Anulado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pagos as $pago)
                    <tr>
                        <td><div class="cell-title">{{ $pago->fecha_pago->format('d/m/Y') }}</div></td>
                        <td class="num" data-label="Monto">L {{ number_format((float) $pago->monto, 2) }}</td>
                        <td class="hidden md:table-cell">{{ $pago->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @if ($pago->comprobante_path !== null)
                                <a href="{{ route('pagos.comprobante', $pago) }}" class="btn-link">Comprobante</a>
                            @endif
                            <form method="POST" action="{{ route('pagos.restaurar', $pago) }}" class="inline">
                                @csrf
                                <button type="submit" class="btn-link">Restaurar</button>
                            </form>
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
