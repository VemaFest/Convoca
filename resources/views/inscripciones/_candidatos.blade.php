@if ($participantes->isEmpty())
    <div class="px-6 py-12 text-center">
        <p class="text-base font-semibold">No hay a quién inscribir con ese criterio</p>
        <p class="mt-1 text-ink-muted">Probá con otro texto o registrá primero al participante.</p>
        <a href="{{ route('eventos.inscripciones.create', $evento) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Participantes que se pueden inscribir</caption>
            <thead>
                <tr>
                    <th scope="col">Participante</th>
                    <th scope="col" class="hidden md:table-cell">Identidad</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($participantes as $participante)
                    <tr>
                        <td><div class="cell-title">{{ $participante->nombreCompleto() }}</div></td>
                        <td class="hidden md:table-cell {{ $participante->identidad === null ? 'cell-empty' : '' }}">{{ $participante->identidad ?? 'Sin dato' }}</td>
                        <td class="cell-actions">
                            <a href="{{ route('eventos.inscripciones.create', ['evento' => $evento, 'participante' => $participante->getKey()]) }}" class="btn-link">Elegir<span class="sr-only"> a {{ $participante->nombreCompleto() }}</span></a>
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
