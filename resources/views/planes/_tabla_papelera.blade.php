@if ($planes->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'incluye_gafetes', 'incluye_informes']))
            <p class="text-base font-semibold">Ningún plan de la papelera coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('planes.papelera') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Los planes que elimines aparecen acá y podés restaurarlos.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Planes en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Plan</th>
                    <th scope="col" class="hidden md:table-cell">Eliminado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($planes as $plan)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $plan->nombre_plan }}</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $plan->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @can('restore', $plan)
                                <form method="POST" action="{{ route('planes.restaurar', $plan) }}" class="inline">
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
            Mostrando {{ $planes->firstItem() }}–{{ $planes->lastItem() }} de {{ $planes->total() }}
        </p>
        {{ $planes->withQueryString()->links() }}
    </div>
@endif
