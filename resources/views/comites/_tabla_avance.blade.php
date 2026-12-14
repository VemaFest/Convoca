@if ($comites->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'vencidas']))
            <p class="text-base font-semibold">Ningún comité coincide con los filtros</p>
            <a href="{{ route('eventos.comites.avance', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Este evento todavía no tiene comités</p>
            <p class="mt-1 text-ink-muted">El avance aparece cuando haya comités con tareas.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Avance de cada comité</caption>
            <thead>
                <tr>
                    <th scope="col">Comité</th>
                    <th scope="col" class="hidden md:table-cell">Total</th>
                    <th scope="col" class="hidden md:table-cell">Completadas</th>
                    <th scope="col">Pendientes</th>
                    <th scope="col">Vencidas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($comites as $comite)
                    <tr>
                        <td>
                            <a href="{{ route('comites.tareas.index', $comite) }}" class="cell-title">{{ $comite->nombre_comite }}</a>
                            <div class="text-meta text-ink-muted md:hidden">{{ $comite->completadas }} de {{ $comite->total }} completadas</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $comite->total }}</td>
                        <td class="hidden md:table-cell">{{ $comite->completadas }}</td>
                        <td data-label="Pendientes">{{ $comite->pendientes }}</td>
                        <td data-label="Vencidas">
                            @if ($comite->vencidas > 0)
                                <x-ui.badge tono="danger">{{ $comite->vencidas }} {{ $comite->vencidas === 1 ? 'vencida' : 'vencidas' }}</x-ui.badge>
                            @else
                                0
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $comites->firstItem() }}–{{ $comites->lastItem() }} de {{ $comites->total() }}
        </p>
        {{ $comites->withQueryString()->links() }}
    </div>
@endif
