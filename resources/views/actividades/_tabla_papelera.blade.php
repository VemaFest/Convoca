@if ($actividades->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Nada de la papelera coincide con la búsqueda</p>
            <a href="{{ route('eventos.actividades.papelera', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Las actividades que elimines aparecen acá y podés restaurarlas.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Actividades en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Actividad</th>
                    <th scope="col" class="hidden md:table-cell">Eliminada</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($actividades as $actividad)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $actividad->titulo }}</div>
                            <div class="text-meta text-ink-muted">{{ $actividad->fecha_hora_inicio->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $actividad->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @unless ($evento->esSoloLectura())
                                <form method="POST" action="{{ route('eventos.actividades.restaurar', [$evento, $actividad]) }}" class="inline">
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
            Mostrando {{ $actividades->firstItem() }}–{{ $actividades->lastItem() }} de {{ $actividades->total() }}
        </p>
        {{ $actividades->withQueryString()->links() }}
    </div>
@endif
