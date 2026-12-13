{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $tarea. --}}
<p class="mt-2 text-ink-muted">Pasa a la papelera del comité, con su estado y su responsable.</p>

<form method="POST" action="{{ route('tareas.destroy', $tarea) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('comites.tareas.index', $tarea->id_comite) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>
