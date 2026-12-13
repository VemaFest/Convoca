{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $evento y $actividad. --}}
<p class="mt-2 text-ink-muted">Sale de la agenda y pasa a la papelera.</p>

<form method="POST" action="{{ route('eventos.actividades.destroy', [$evento, $actividad]) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('eventos.actividades.index', $evento) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>
