@if ($organizaciones->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'id_plan', 'activa']))
            <p class="text-base font-semibold">Ninguna organización de la papelera coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('organizaciones.papelera') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Las organizaciones que elimines aparecen acá y podés restaurarlas.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Organizaciones en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Organización</th>
                    <th scope="col" class="hidden md:table-cell">Plan</th>
                    <th scope="col" class="hidden md:table-cell">Eliminada</th>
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
                        <td class="hidden md:table-cell">{{ $organizacion->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @can('restore', $organizacion)
                                <form method="POST" action="{{ route('organizaciones.restaurar', $organizacion) }}" class="inline">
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
            Mostrando {{ $organizaciones->firstItem() }}–{{ $organizaciones->lastItem() }} de {{ $organizaciones->total() }}
        </p>
        {{ $organizaciones->withQueryString()->links() }}
    </div>
@endif
