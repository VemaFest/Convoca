{{-- Para cuando el gafete se extravió (RF-M4-11): se busca por nombre o identidad y se registra desde la fila. --}}
@if ($inscripciones->isEmpty())
    @include('asistencias._vacio')
@else
    <ul class="divide-y divide-border">
        @foreach ($inscripciones as $inscripcion)
            <li class="flex items-center justify-between gap-3 px-4 py-3">
                <div class="min-w-0">
                    <p class="cell-title">{{ $inscripcion->participante->nombreCompleto() }}</p>
                    <p class="text-meta text-ink-muted">{{ $inscripcion->participante->identidad }}</p>
                </div>
                @if ($inscripcion->asistencia !== null)
                    <x-ui.badge tono="success">Presente · {{ $inscripcion->asistencia->fecha_hora_entrada->format('H:i') }}</x-ui.badge>
                @else
                    <form method="POST" action="{{ route('registro-entrada.store', $evento) }}">
                        @csrf
                        <input type="hidden" name="id_inscripcion" value="{{ $inscripcion->getKey() }}">
                        <button type="submit" class="btn btn-secondary">Registrar<span class="sr-only"> entrada de {{ $inscripcion->participante->nombreCompleto() }}</span></button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $inscripciones->firstItem() }}–{{ $inscripciones->lastItem() }} de {{ $inscripciones->total() }}
        </p>
        {{ $inscripciones->withQueryString()->links() }}
    </div>
@endif
