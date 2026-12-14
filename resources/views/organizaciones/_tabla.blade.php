@if ($organizaciones->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'id_plan', 'activa']))
            <p class="text-base font-semibold">Ninguna organización coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('organizaciones.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay organizaciones</p>
            <p class="mt-1 text-ink-muted">Creá la primera para que pueda tener eventos y usuarios.</p>
            @can('create', App\Models\Organizacion::class)
                <a href="{{ route('organizaciones.create') }}" class="btn btn-primary mt-4" data-dialogo>Nueva organización</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Organizaciones</caption>
            <thead>
                <tr>
                    <th scope="col">Organización</th>
                    <th scope="col" class="hidden md:table-cell">Plan</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="num hidden md:table-cell">Eventos</th>
                    <th scope="col" class="num hidden md:table-cell">Participantes</th>
                    <th scope="col" class="hidden lg:table-cell">Vence</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($organizaciones as $organizacion)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <x-ui.org-logo :path="$organizacion->logo_path" :nombre="$organizacion->nombre_organizacion" :size="32" />
                                <div>
                                    <div class="cell-title">{{ $organizacion->nombre_organizacion }}</div>
                                    <div class="text-meta text-ink-muted">{{ $organizacion->slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="hidden md:table-cell">
                            {{ $organizacion->plan->nombre_plan }}
                            <span class="text-meta text-ink-muted">· {{ $organizacion->modalidad->nombre_modalidad }}</span>
                        </td>
                        <td data-label="Estado">
                            <x-ui.badge :tono="$organizacion->tonoEstado()">{{ $organizacion->estado() }}</x-ui.badge>
                            @if ($organizacion->limitesSuperados() !== [])
                                <x-ui.badge tono="warning">Supera el límite de {{ implode(' y ', $organizacion->limitesSuperados()) }}</x-ui.badge>
                            @endif
                        </td>
                        <td class="num hidden md:table-cell">{{ $organizacion->eventos_count }} de {{ $organizacion->plan->max_eventos ?? '∞' }}</td>
                        <td class="num hidden md:table-cell">{{ $organizacion->participantes_count }} de {{ $organizacion->plan->max_participantes ?? '∞' }}</td>
                        <td class="hidden lg:table-cell {{ $organizacion->fecha_vencimiento === null ? 'cell-empty' : '' }}">
                            {{ $organizacion->fecha_vencimiento?->format('d/m/Y') ?? 'No vence' }}
                        </td>
                        <td class="cell-actions">
                            @can('update', $organizacion)
                                <a href="{{ route('organizaciones.edit', $organizacion) }}" class="btn-link" data-dialogo>Editar</a>
                            @endcan
                            @can('entrar', $organizacion)
                                <form method="POST" action="{{ route('inquilino.entrar', $organizacion) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-link">Entrar</button>
                                </form>
                            @endcan
                            @can('delete', $organizacion)
                                <a href="{{ route('organizaciones.eliminar', $organizacion) }}" class="btn-link" data-dialogo>Eliminar</a>
                            @endcan
                            @can('cambiarEstado', $organizacion)
                                @if ($organizacion->activa)
                                    <a href="{{ route('organizaciones.suspender', $organizacion) }}" class="btn-link" data-dialogo>Suspender</a>
                                @else
                                    <form method="POST" action="{{ route('organizaciones.estado', $organizacion) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="activa" value="1">
                                        <button type="submit" class="btn-link">Activar</button>
                                    </form>
                                @endif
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
            Mostrando {{ $organizaciones->firstItem() }}–{{ $organizaciones->lastItem() }} de {{ $organizaciones->total() }}
        </p>
        {{ $organizaciones->withQueryString()->links() }}
    </div>
@endif
