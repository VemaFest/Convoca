@if ($contactos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Ningún contacto coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('participantes.contactos.index', $participante) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay contactos de emergencia</p>
            <p class="mt-1 text-ink-muted">Agregá a quién avisar si hace falta.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Contactos de emergencia</caption>
            <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Teléfono</th>
                    <th scope="col" class="hidden md:table-cell">Parentesco</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($contactos as $contacto)
                    <tr>
                        <td><div class="cell-title">{{ $contacto->nombre_contacto }}</div></td>
                        <td>{{ $contacto->telefono }}</td>
                        <td class="hidden md:table-cell {{ $contacto->parentesco === null ? 'cell-empty' : '' }}">{{ $contacto->parentesco ?? 'Sin dato' }}</td>
                        <td class="cell-actions">
                            @can('update', $contacto)
                                <a href="{{ route('participantes.contactos.edit', [$participante, $contacto]) }}" class="btn-link" data-dialogo>Editar</a>
                            @endcan
                            @can('delete', $contacto)
                                <a href="{{ route('participantes.contactos.eliminar', [$participante, $contacto]) }}" class="btn-link" data-dialogo>Eliminar</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $contactos->firstItem() }}–{{ $contactos->lastItem() }} de {{ $contactos->total() }}
        </p>
        {{ $contactos->withQueryString()->links() }}
    </div>
@endif
