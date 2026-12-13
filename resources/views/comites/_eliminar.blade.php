{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $evento y $comite. --}}
<p class="mt-2 text-ink-muted">Pasa a la papelera, con su equipo y sus tareas. Se puede restaurar.</p>

<form method="POST" action="{{ route('comites.destroy', $comite) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('eventos.comites.index', $evento) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>
