@if ($tarifas->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'con_precio']))
            <p class="text-base font-semibold">Ninguna tarifa coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Este plan todavía no tiene tarifas</p>
            <p class="mt-1 text-ink-muted">Mientras no tenga precio, no se puede asignar a ninguna organización. Agregá una por cada modalidad de cobro en que se pueda contratar.</p>
            @can('create', App\Models\PlanTarifa::class)
                <a href="{{ route('planes.tarifas.create', $plan) }}" class="btn btn-primary mt-4" data-dialogo>Agregar tarifa</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Tarifas del plan {{ $plan->nombre_plan }}</caption>
            <thead>
                <tr>
                    <th scope="col">Modalidad</th>
                    <th scope="col" class="num">Precio</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tarifas as $tarifa)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $tarifa->modalidad->nombre_modalidad }}</div>
                        </td>
                        {{-- Por definir (NULL) no es lo mismo que gratis (0.00): nunca se muestra vacío ni como cero. --}}
                        <td class="num {{ $tarifa->precio === null ? 'cell-empty' : '' }}">
                            {{ $tarifa->precioParaMostrar() ?? 'Por definir' }}
                        </td>
                        <td class="cell-actions">
                            @can('update', $tarifa)
                                <a href="{{ route('planes.tarifas.edit', [$plan, $tarifa]) }}" class="btn-link" data-dialogo>Editar</a>
                            @endcan
                            @can('delete', $tarifa)
                                <a href="{{ route('planes.tarifas.eliminar', [$plan, $tarifa]) }}" class="btn-link" data-dialogo>Eliminar</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        {{-- El conteo NO lleva data-list-status: el servidor lo redibuja en cada reemplazo de la región. --}}
        <p class="text-meta text-ink-muted">
            Mostrando {{ $tarifas->firstItem() }}–{{ $tarifas->lastItem() }} de {{ $tarifas->total() }}
        </p>
        {{ $tarifas->withQueryString()->links() }}
    </div>
@endif
