@if ($eventos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado']))
            <p class="text-base font-semibold">Ningún evento coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('registro-entrada.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">No hay eventos para registrar entradas</p>
            <p class="mt-1 text-ink-muted">Se registra en eventos Abiertos o Cerrados.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Eventos para registrar entradas</caption>
            <thead>
                <tr>
                    <th scope="col">Evento</th>
                    <th scope="col" class="hidden sm:table-cell">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eventos as $evento)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $evento->nombre_evento }}</div>
                            <div class="text-meta text-ink-muted">{{ $evento->fecha_inicio->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="hidden sm:table-cell">{{ $evento->estado->nombre_estado_evento }}</td>
                        <td class="cell-actions"><a href="{{ route('registro-entrada.show', $evento) }}" class="btn btn-secondary">Registrar<span class="sr-only"> en {{ $evento->nombre_evento }}</span></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $eventos->firstItem() }}–{{ $eventos->lastItem() }} de {{ $eventos->total() }}
        </p>
        {{ $eventos->withQueryString()->links() }}
    </div>
@endif
