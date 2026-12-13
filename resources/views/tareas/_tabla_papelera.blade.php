@if ($tareas->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado', 'vencidas']))
            <p class="text-base font-semibold">Nada de la papelera coincide con los filtros</p>
            <a href="{{ route('comites.tareas.papelera', $comite) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Las tareas que elimines aparecen acá.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Tareas eliminadas del comité</caption>
            <thead>
                <tr>
                    <th scope="col">Tarea</th>
                    <th scope="col" class="hidden md:table-cell">Eliminada</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tareas as $tarea)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $tarea->titulo }}</div>
                            <div class="text-meta text-ink-muted">{{ $tarea->estado->nombre_estado_tarea }} · {{ $tarea->responsable?->participante->nombreCompleto() ?? 'Sin asignar' }}</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $tarea->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @unless ($comite->evento->esSoloLectura())
                                <form method="POST" action="{{ route('tareas.restaurar', $tarea) }}" class="inline">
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
            Mostrando {{ $tareas->firstItem() }}–{{ $tareas->lastItem() }} de {{ $tareas->total() }}
        </p>
        {{ $tareas->withQueryString()->links() }}
    </div>
@endif
