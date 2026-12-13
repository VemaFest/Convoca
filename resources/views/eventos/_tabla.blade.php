@if ($eventos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado', 'tipo', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún evento coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('eventos.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay eventos</p>
            <p class="mt-1 text-ink-muted">Creá el primero; nace en Borrador y lo abrís cuando esté listo.</p>
            @can('create', App\Models\Evento::class)
                <a href="{{ route('eventos.create') }}" class="btn btn-primary mt-4" data-dialogo>Nuevo evento</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Eventos</caption>
            <thead>
                <tr>
                    <th scope="col">Evento</th>
                    <th scope="col" class="hidden md:table-cell">Inicio</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="num hidden lg:table-cell">Cupo</th>
                    <th scope="col" class="num hidden md:table-cell">Costo</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eventos as $evento)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $evento->nombre_evento }}</div>
                            <div class="text-meta text-ink-muted">{{ $evento->tipoEvento->nombre_tipo_evento }}{{ $evento->tipoEvento->trashed() ? ' (eliminado)' : '' }}</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $evento->fecha_inicio->format('d/m/Y H:i') }}</td>
                        <td><x-ui.badge :tono="$evento->estado->tono()">{{ $evento->estado->nombre_estado_evento }}</x-ui.badge></td>
                        <td class="num hidden lg:table-cell {{ $evento->cupo === null ? 'cell-empty' : '' }}">{{ $evento->cupo ?? 'Sin límite' }}</td>
                        <td class="num hidden md:table-cell">{{ $evento->costoParaMostrar() }}</td>
                        <td class="cell-actions">
                            @can('view', $evento)
                                <a href="{{ route('eventos.show', $evento) }}" class="btn-link">Ver</a>
                            @endcan
                            @can('update', $evento)
                                @unless ($evento->esSoloLectura())
                                    <a href="{{ route('eventos.edit', $evento) }}" class="btn-link" data-dialogo>Editar</a>
                                @endunless
                            @endcan
                            @can('delete', $evento)
                                <a href="{{ route('eventos.eliminar', $evento) }}" class="btn-link" data-dialogo>Eliminar</a>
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
            Mostrando {{ $eventos->firstItem() }}–{{ $eventos->lastItem() }} de {{ $eventos->total() }}
        </p>
        {{ $eventos->withQueryString()->links() }}
    </div>
@endif
