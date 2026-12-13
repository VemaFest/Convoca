{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $inscripcion. --}}
<p class="mt-2 text-ink-muted">Sale del evento «{{ $inscripcion->evento->nombre_evento }}» y pasa a la papelera. Si la persona desistió, mejor cancelala: queda en el listado.</p>

<form method="POST" action="{{ route('inscripciones.destroy', $inscripcion) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('inscripciones.show', $inscripcion) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>
