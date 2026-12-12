@if ($tarifas->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'con_precio']))
            <p class="text-base font-semibold">Ninguna tarifa de la papelera coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('planes.tarifas.papelera', $plan) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Las tarifas que elimines aparecen acá y podés restaurarlas.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Tarifas del plan {{ $plan->nombre_plan }} en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Modalidad</th>
                    <th scope="col" class="num">Precio</th>
                    <th scope="col" class="hidden md:table-cell">Eliminada</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tarifas as $tarifa)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $tarifa->modalidad->nombre_modalidad }}</div>
                        </td>
                        <td class="num {{ $tarifa->precio === null ? 'cell-empty' : '' }}">
                            {{ $tarifa->precioParaMostrar() ?? 'Por definir' }}
                        </td>
                        <td class="hidden md:table-cell">{{ $tarifa->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @can('restore', $tarifa)
                                <form method="POST" action="{{ route('planes.tarifas.restaurar', [$plan, $tarifa]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-link">Restaurar</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $tarifas->firstItem() }}–{{ $tarifas->lastItem() }} de {{ $tarifas->total() }}
        </p>
        {{ $tarifas->withQueryString()->links() }}
    </div>
@endif
