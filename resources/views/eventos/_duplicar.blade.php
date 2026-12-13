{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $evento. --}}
<p class="mt-2 text-ink-muted">Se crea una copia en Borrador con la agenda, los comités, su gente y sus tareas. No copia las inscripciones.</p>
<p class="mt-2 text-ink-muted">Las fechas del evento y de la agenda quedan iguales: ajustalas en la copia. Las tareas empiezan Pendientes y sin fecha límite.</p>

<form method="POST" action="{{ route('eventos.duplicar.store', $evento) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    <a href="{{ route('eventos.show', $evento) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-primary">Duplicar</button>
</form>
