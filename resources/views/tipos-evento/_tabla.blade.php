@if ($tipos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún tipo de evento coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('tipos-evento.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay tipos de evento</p>
            <p class="mt-1 text-ink-muted">Creá el primero (retiro, capacitación, convención…) para poder clasificar tus eventos.</p>
            @can('create', App\Models\TipoEvento::class)
                <a href="{{ route('tipos-evento.create') }}" class="btn btn-primary mt-4" data-dialogo>Nuevo tipo</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Tipos de evento</caption>
            <thead>
                <tr>
                    <th scope="col">Tipo de evento</th>
                    <th scope="col" class="num">Eventos</th>
                    <th scope="col" class="hidden md:table-cell">Creado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tipos as $tipo)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $tipo->nombre_tipo_evento }}</div>
                        </td>
                        <td class="num">{{ $tipo->eventos_count }}</td>
                        <td class="hidden md:table-cell">{{ $tipo->created_at->format('d/m/Y') }}</td>
                        <td class="cell-actions">
                            @can('update', $tipo)
                                <a href="{{ route('tipos-evento.edit', $tipo) }}" class="btn-link" data-dialogo>Editar</a>
                            @endcan
                            @can('delete', $tipo)
                                <a href="{{ route('tipos-evento.eliminar', $tipo) }}" class="btn-link" data-dialogo>Eliminar</a>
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
            Mostrando {{ $tipos->firstItem() }}–{{ $tipos->lastItem() }} de {{ $tipos->total() }}
        </p>
        {{ $tipos->withQueryString()->links() }}
    </div>
@endif
