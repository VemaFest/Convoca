@if ($miembros->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'rol']))
            <p class="text-base font-semibold">Nadie del equipo coincide con la búsqueda</p>
            <a href="{{ route('comites.show', $comite) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Este comité todavía no tiene equipo</p>
            <p class="mt-1 text-ink-muted">Sumá personas de tu lista de participantes.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Equipo del comité</caption>
            <thead>
                <tr>
                    <th scope="col">Persona</th>
                    <th scope="col">Rol</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($miembros as $miembro)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $miembro->participante->nombreCompleto() }}{{ $miembro->participante->trashed() ? ' (eliminado)' : '' }}</div>
                            @if ($miembro->participante->identidad !== null)
                                <div class="text-meta text-ink-muted">{{ $miembro->participante->identidad }}</div>
                            @endif
                        </td>
                        <td data-label="Rol">{{ $miembro->rol->nombre_rol_comite }}</td>
                        <td class="cell-actions">
                            @unless ($comite->evento->esSoloLectura())
                                @can('update', $miembro)
                                    <a href="{{ route('miembros.edit', $miembro) }}" class="btn-link" data-dialogo>Cambiar rol</a>
                                @endcan
                                @can('delete', $miembro)
                                    <a href="{{ route('miembros.eliminar', $miembro) }}" class="btn-link" data-dialogo>Quitar</a>
                                @endcan
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $miembros->firstItem() }}–{{ $miembros->lastItem() }} de {{ $miembros->total() }}
        </p>
        {{ $miembros->withQueryString()->links() }}
    </div>
@endif
