@if ($participantes->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'sexo', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún participante coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('participantes.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay participantes</p>
            <p class="mt-1 text-ink-muted">Registrá el primero para poder inscribirlo en tus eventos.</p>
            @can('create', App\Models\Participante::class)
                <a href="{{ route('participantes.create') }}" class="btn btn-primary mt-4" data-dialogo>Nuevo participante</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Participantes</caption>
            <thead>
                <tr>
                    <th scope="col">Participante</th>
                    <th scope="col" class="hidden md:table-cell">Identidad</th>
                    <th scope="col" class="hidden md:table-cell">Teléfono</th>
                    <th scope="col" class="num hidden lg:table-cell">Edad</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($participantes as $participante)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $participante->apellidos }}, {{ $participante->nombres }}</div>
                            @if ($participante->correo_electronico !== null)
                                <div class="text-meta text-ink-muted">{{ $participante->correo_electronico }}</div>
                            @endif
                        </td>
                        <td class="hidden md:table-cell {{ $participante->identidad === null ? 'cell-empty' : '' }}">{{ $participante->identidad ?? 'Sin identidad' }}</td>
                        <td class="hidden md:table-cell {{ $participante->telefono === null ? 'cell-empty' : '' }}">{{ $participante->telefono ?? 'Sin teléfono' }}</td>
                        <td class="num hidden lg:table-cell {{ $participante->edad() === null ? 'cell-empty' : '' }}">{{ $participante->edad() ?? '—' }}</td>
                        <td class="cell-actions">
                            @can('view', $participante)
                                <a href="{{ route('participantes.show', $participante) }}" class="btn-link">Ver</a>
                            @endcan
                            @can('update', $participante)
                                <a href="{{ route('participantes.edit', $participante) }}" class="btn-link" data-dialogo>Editar</a>
                            @endcan
                            @can('delete', $participante)
                                <a href="{{ route('participantes.eliminar', $participante) }}" class="btn-link" data-dialogo>Eliminar</a>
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
            Mostrando {{ $participantes->firstItem() }}–{{ $participantes->lastItem() }} de {{ $participantes->total() }}
        </p>
        {{ $participantes->withQueryString()->links() }}
    </div>
@endif
