@if ($inscripciones->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado']))
            <p class="text-base font-semibold">Nada de la papelera coincide con la búsqueda</p>
            <a href="{{ route('eventos.inscripciones.papelera', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Las inscripciones que elimines aparecen acá y podés restaurarlas.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Inscripciones en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Participante</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="hidden md:table-cell">Eliminada</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($inscripciones as $inscripcion)
                    <tr>
                        <td><div class="cell-title">{{ $inscripcion->participante->nombreCompleto() }}</div></td>
                        <td><x-ui.badge :tono="$inscripcion->estado->tono()">{{ $inscripcion->estado->nombre_estado_inscripcion }}</x-ui.badge></td>
                        <td class="hidden md:table-cell">{{ $inscripcion->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @if ($evento->permiteCambiarInscripciones())
                                <form method="POST" action="{{ route('inscripciones.restaurar', $inscripcion) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-link">Restaurar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $inscripciones->firstItem() }}–{{ $inscripciones->lastItem() }} de {{ $inscripciones->total() }}
        </p>
        {{ $inscripciones->withQueryString()->links() }}
    </div>
@endif
