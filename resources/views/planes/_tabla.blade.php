@if ($planes->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'incluye_gafetes', 'incluye_informes']))
            <p class="text-base font-semibold">Ningún plan coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('planes.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay planes</p>
            <p class="mt-1 text-ink-muted">Creá el primero para poder asignarlo a una organización.</p>
            @can('create', App\Models\Plan::class)
                <a href="{{ route('planes.create') }}" class="btn btn-primary mt-4" data-dialogo>Nuevo plan</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Planes</caption>
            <thead>
                <tr>
                    <th scope="col">Plan</th>
                    <th scope="col" class="hidden md:table-cell">Precio</th>
                    <th scope="col" class="num hidden md:table-cell">Eventos</th>
                    <th scope="col" class="num hidden lg:table-cell">Participantes</th>
                    <th scope="col" class="hidden xl:table-cell">Incluye</th>
                    <th scope="col" class="num hidden sm:table-cell">Organizaciones</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($planes as $plan)
                    @php($tarifas = $plan->tarifas->sortBy('id_modalidad'))
                    <tr>
                        <td>
                            <div class="cell-title"><a href="{{ route('planes.show', $plan) }}">{{ $plan->nombre_plan }}</a></div>
                            @if ($tarifas->isEmpty())
                                <a href="{{ route('planes.tarifas.index', $plan) }}" class="badge badge-warning">Sin tarifas: no se puede asignar</a>
                            @else
                                <div class="cell-sub md:hidden">
                                    @foreach ($tarifas as $tarifa)
                                        <div>{{ $tarifa->modalidad->nombre_modalidad }}: {{ $tarifa->precioParaMostrar() ?? 'por definir' }}</div>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="hidden whitespace-nowrap md:table-cell">
                            @forelse ($tarifas as $tarifa)
                                <div class="flex justify-between gap-4">
                                    <span class="text-ink-muted">{{ $tarifa->modalidad->nombre_modalidad }}</span>
                                    <span class="tabular-nums {{ $tarifa->precio === null ? 'cell-empty' : 'font-semibold' }}">{{ $tarifa->precioParaMostrar() ?? 'Por definir' }}</span>
                                </div>
                            @empty
                                <span class="cell-empty">—</span>
                            @endforelse
                        </td>
                        <td class="num hidden md:table-cell {{ $plan->max_eventos === null ? 'cell-empty' : '' }}">
                            {{ $plan->max_eventos ?? 'Sin límite' }}
                        </td>
                        <td class="num hidden lg:table-cell {{ $plan->max_participantes === null ? 'cell-empty' : '' }}">
                            {{ $plan->max_participantes ?? 'Sin límite' }}
                        </td>
                        <td class="hidden xl:table-cell {{ $plan->inclusiones() === [] ? 'cell-empty' : '' }}">
                            {{ $plan->inclusiones() === [] ? 'Nada adicional' : implode(', ', $plan->inclusiones()) }}
                        </td>
                        <td class="num hidden sm:table-cell {{ $plan->organizaciones_count === 0 ? 'cell-empty' : '' }}">{{ $plan->organizaciones_count }}</td>
                        <td class="cell-actions">
                            <a href="{{ route('planes.show', $plan) }}" class="btn-link">Ver</a>
                            @can('update', $plan)
                                <a href="{{ route('planes.edit', $plan) }}" class="btn-link" data-dialogo>Editar</a>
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
            Mostrando {{ $planes->firstItem() }}–{{ $planes->lastItem() }} de {{ $planes->total() }}
        </p>
        {{ $planes->withQueryString()->links() }}
    </div>
@endif
