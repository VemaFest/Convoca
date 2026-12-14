@if ($inscripciones->isEmpty())
    @include('asistencias._vacio')
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Asistencia del evento</caption>
            <thead>
                <tr>
                    <th scope="col">Participante</th>
                    <th scope="col">Asistencia</th>
                    <th scope="col" class="hidden md:table-cell">Entrada</th>
                    <th scope="col" class="hidden lg:table-cell">Registró</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($inscripciones as $inscripcion)
                    <tr>
                        <td><div class="cell-title">{{ $inscripcion->participante->nombreCompleto() }}</div></td>
                        <td data-label="Asistencia"><x-ui.badge :tono="config('convoca.tonos.asistencia.'.$inscripcion->getAttribute('asistencia_texto'), 'neutral')">{{ $inscripcion->getAttribute('asistencia_texto') }}</x-ui.badge></td>
                        <td class="hidden md:table-cell">{{ $inscripcion->asistencia?->fecha_hora_entrada->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="hidden lg:table-cell">{{ $inscripcion->asistencia?->registrador?->name ?? '—' }}</td>
                        <td class="cell-actions">
                            @if ($inscripcion->asistencia !== null && $evento->admiteRegistroDeEntrada())
                                @can('delete', $inscripcion->asistencia)
                                    <a href="{{ route('asistencias.eliminar', $inscripcion->asistencia) }}" class="btn-link" data-dialogo>Anular</a>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $inscripciones->firstItem() }}–{{ $inscripciones->lastItem() }} de {{ $inscripciones->total() }}
        </p>
        {{ $inscripciones->withQueryString()->links() }}
    </div>
@endif
