{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $tarea y $volver. --}}
<p class="mt-2 text-ink-muted">La tarea queda Cancelada y ya no se puede cambiar de estado.</p>

<form method="POST" action="{{ route('tareas.estado', $tarea) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('PATCH')
    <input type="hidden" name="id_estado_tarea" value="{{ App\Models\EstadoTarea::CANCELADA }}">
    <a href="{{ $volver }}" class="btn btn-ghost" data-dialogo-cerrar>Volver</a>
    <button type="submit" class="btn btn-danger">Cancelar tarea</button>
</form>
