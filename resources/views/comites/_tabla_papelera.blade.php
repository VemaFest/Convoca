@if ($comites->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Nada de la papelera coincide con la búsqueda</p>
            <a href="{{ route('eventos.comites.papelera', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Los comités que elimines aparecen acá y podés restaurarlos.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Comités en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Comité</th>
                    <th scope="col" class="hidden md:table-cell">Eliminado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($comites as $comite)
                    <tr>
                        <td><div class="cell-title">{{ $comite->nombre_comite }}</div></td>
                        <td class="hidden md:table-cell">{{ $comite->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @unless ($evento->esSoloLectura())
                                <form method="POST" action="{{ route('comites.restaurar', $comite) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-link">Restaurar</button>
                                </form>
                            @endunless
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
