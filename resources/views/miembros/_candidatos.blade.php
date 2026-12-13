@if ($participantes->isEmpty())
    <div class="px-6 py-12 text-center">
        <p class="text-base font-semibold">No hay a quién sumar con ese criterio</p>
        <p class="mt-1 text-ink-muted">Probá con otro texto o registrá primero al participante.</p>
        <a href="{{ route('comites.miembros.create', $comite) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Participantes que se pueden sumar al comité</caption>
            <thead>
                <tr>
                    <th scope="col">Participante</th>
                    <th scope="col"><span class="sr-only">Rol y agregar</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($participantes as $participante)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $participante->nombreCompleto() }}</div>
                            @if ($participante->identidad !== null)
                                <div class="text-meta text-ink-muted">{{ $participante->identidad }}</div>
                            @endif
                        </td>
                        <td class="cell-actions">
                            <form method="POST" action="{{ route('comites.miembros.store', $comite) }}" class="flex flex-wrap items-center justify-end gap-2">
                                @csrf
                                <input type="hidden" name="id_participante" value="{{ $participante->getKey() }}">
                                <label for="rol-{{ $participante->getKey() }}" class="sr-only">Rol de {{ $participante->nombreCompleto() }}</label>
                                <div class="filter-item">
                                    <select id="rol-{{ $participante->getKey() }}" name="id_rol_comite" class="select">
                                        @foreach ($roles as $id => $nombre)
                                            <option value="{{ $id }}" @selected($id === App\Models\RolComite::MIEMBRO)>{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-secondary">Agregar</button>
                            </form>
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
