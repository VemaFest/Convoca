{{--
    Parcial del molde L1. La devuelve el controlador cuando la petición es AJAX
    y se incluye en la vista completa dentro de [data-list-region].
    Prioridad de columnas: 1 siempre, 2 desde md, 3 desde lg. Máximo siete.
--}}
@if ($eventos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'id_estado_evento']))
            <p class="text-base font-semibold">Ningún evento coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('moldes.listado') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay eventos</p>
            <p class="mt-1 text-ink-muted">Creá el primero para abrir inscripciones.</p>
            <a href="{{ route('moldes.formulario') }}" class="btn btn-primary mt-4">Nuevo evento</a>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Eventos</caption>
            <thead>
                <tr>
                    <th scope="col">Evento</th>
                    <th scope="col" class="hidden md:table-cell">Sede</th>
                    <th scope="col">Fechas</th>
                    <th scope="col" class="num hidden lg:table-cell">Cupo</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="num">Recaudado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($eventos as $evento)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $evento->nombre_evento }}</div>
                            <div class="cell-sub">{{ $evento->tipo }}</div>
                        </td>
                        <td class="hidden md:table-cell {{ $evento->sede ? '' : 'cell-empty' }}">
                            {{ $evento->sede ?? 'Sede por definir' }}
                        </td>
                        <td>{{ $evento->fecha_inicio }}</td>
                        <td class="num hidden lg:table-cell {{ $evento->cupo ? '' : 'cell-empty' }}">
                            {{ $evento->cupo ?? 'Sin límite' }}
                        </td>
                        <td>
                            <x-ui.badge :tono="$evento->estado->tono()">{{ $evento->estado->nombre_estado_evento }}</x-ui.badge>
                        </td>
                        <td class="num {{ $evento->recaudado > 0 ? '' : 'cell-empty' }}">
                            {{ $evento->recaudado > 0 ? 'L '.number_format($evento->recaudado, 2) : 'Sin costo' }}
                        </td>
                        <td class="cell-actions">
                            <a href="#" class="btn-link">Ver</a>
                            <a href="{{ route('moldes.formulario') }}" class="btn-link">Editar</a>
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
