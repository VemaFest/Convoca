@if ($participantes->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'sexo', 'desde', 'hasta']))
            <p class="text-base font-semibold">Nada de la papelera coincide con la búsqueda</p>
            <a href="{{ route('participantes.papelera') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Los participantes que elimines aparecen acá y podés restaurarlos.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Participantes en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Participante</th>
                    <th scope="col" class="hidden md:table-cell">Identidad</th>
                    <th scope="col" class="hidden md:table-cell">Eliminado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($participantes as $participante)
                    <tr>
                        <td><div class="cell-title">{{ $participante->apellidos }}, {{ $participante->nombres }}</div></td>
                        <td class="hidden md:table-cell {{ $participante->identidad === null ? 'cell-empty' : '' }}">{{ $participante->identidad ?? 'Sin identidad' }}</td>
                        <td class="hidden md:table-cell">{{ $participante->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @can('restore', $participante)
                                <form method="POST" action="{{ route('participantes.restaurar', $participante) }}" class="inline">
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
            Mostrando {{ $participantes->firstItem() }}–{{ $participantes->lastItem() }} de {{ $participantes->total() }}
        </p>
        {{ $participantes->withQueryString()->links() }}
    </div>
@endif
