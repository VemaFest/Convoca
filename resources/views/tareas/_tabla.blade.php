{{-- El tablero de un comité y «Mis tareas»: sin $comite es la segunda, y la columna dice de qué comité es cada una. --}}
@php $propias = ! isset($comite); @endphp
@if ($tareas->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'estado', 'vencidas']))
            <p class="text-base font-semibold">Ninguna tarea coincide con los filtros</p>
            <a href="{{ $propias ? route('mis-tareas') : route('comites.tareas.index', $comite) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @elseif ($propias)
            <p class="text-base font-semibold">No tenés tareas a cargo</p>
            <p class="mt-1 text-ink-muted">Cuando en un comité te asignen una, aparece acá.</p>
        @else
            <p class="text-base font-semibold">Este comité todavía no tiene tareas</p>
            <p class="mt-1 text-ink-muted">Cada tarea puede tener un responsable del equipo y una fecha límite.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">{{ $propias ? 'Mis tareas' : 'Tareas del comité' }}</caption>
            <thead>
                <tr>
                    <th scope="col">Tarea</th>
                    <th scope="col" class="hidden md:table-cell">{{ $propias ? 'Comité' : 'Responsable' }}</th>
                    <th scope="col" class="hidden md:table-cell">Fecha límite</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            {{-- Un grupo por estado (RF-M5-09). La consulta ya las trae ordenadas así. --}}
            @foreach ($tareas->getCollection()->groupBy('id_estado_tarea') as $grupo)
            <tbody>
                <tr>
                    <th scope="rowgroup" colspan="4">
                        <x-ui.badge :tono="$grupo->first()->estado->tono()">{{ $grupo->first()->estado->nombre_estado_tarea }}</x-ui.badge>
                    </th>
                </tr>
                @foreach ($grupo as $tarea)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $tarea->titulo }}</div>
                            {{-- En pantalla angosta la columna no cabe junto a las acciones: va bajo el título. --}}
                            <div class="text-meta text-ink-muted md:hidden">{{ $propias ? $tarea->comite->nombre_comite.' · '.$tarea->comite->evento->nombre_evento : ($tarea->responsable?->participante->nombreCompleto() ?? 'Sin asignar') }}</div>
                            @if ($tarea->estaVencida())
                                <p><x-ui.badge tono="danger">Vencida el {{ $tarea->fecha_limite->format('d/m/Y') }}</x-ui.badge></p>
                            @endif
                            @if ($tarea->descripcion !== null)
                                <div class="text-meta text-ink-muted">{{ Str::limit($tarea->descripcion, 90) }}</div>
                            @endif
                        </td>
                        @if ($propias)
                            <td class="hidden md:table-cell">{{ $tarea->comite->nombre_comite }}<div class="text-meta text-ink-muted">{{ $tarea->comite->evento->nombre_evento }}</div></td>
                        @else
                            <td class="hidden md:table-cell {{ $tarea->responsable === null ? 'cell-empty' : '' }}">{{ $tarea->responsable?->participante->nombreCompleto() ?? 'Sin asignar' }}</td>
                        @endif
                        <td class="hidden md:table-cell {{ $tarea->fecha_limite === null ? 'cell-empty' : '' }}">{{ $tarea->fecha_limite?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                        <td class="cell-actions">
                            @unless ($tarea->comite->evento->esSoloLectura())
                                <div class="flex flex-col items-end gap-2 md:flex-row md:items-center md:justify-end md:gap-3">
                                    @can('cambiarEstado', $tarea)
                                        @include('tareas._acciones')
                                    @endcan
                                    @unless ($propias)
                                        @can('update', $tarea)
                                            <a href="{{ route('tareas.edit', $tarea) }}" class="btn-link" data-dialogo>Editar</a>
                                        @endcan
                                        @can('delete', $tarea)
                                            <a href="{{ route('tareas.eliminar', $tarea) }}" class="btn-link" data-dialogo>Eliminar</a>
                                        @endcan
                                    @endunless
                                </div>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @endforeach
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $tareas->firstItem() }}–{{ $tareas->lastItem() }} de {{ $tareas->total() }}
        </p>
        {{ $tareas->withQueryString()->links() }}
    </div>
@endif
