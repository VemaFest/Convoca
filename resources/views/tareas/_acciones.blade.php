{{-- Solo los pasos que la máquina de estados permite desde el actual. Recibe $tarea. --}}
@if ($tarea->puedePasarA(App\Models\EstadoTarea::EN_PROCESO) || $tarea->puedePasarA(App\Models\EstadoTarea::COMPLETADA))
    <form method="POST" action="{{ route('tareas.estado', $tarea) }}">
        @csrf
        @method('PATCH')
        @if ($tarea->puedePasarA(App\Models\EstadoTarea::EN_PROCESO))
            <button type="submit" name="id_estado_tarea" value="{{ App\Models\EstadoTarea::EN_PROCESO }}" class="btn btn-secondary">Empezar</button>
        @else
            <button type="submit" name="id_estado_tarea" value="{{ App\Models\EstadoTarea::COMPLETADA }}" class="btn btn-secondary">Completar</button>
        @endif
    </form>
@endif
@if ($tarea->puedePasarA(App\Models\EstadoTarea::CANCELADA))
    <a href="{{ route('tareas.cancelar', $tarea) }}" class="btn-link" data-dialogo>Cancelar tarea</a>
@endif
