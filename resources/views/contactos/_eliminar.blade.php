{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $participante y $contacto. --}}
<p class="mt-2 text-ink-muted">Deja de figurar como contacto de {{ $participante->nombreCompleto() }} y pasa a la papelera.</p>

<form method="POST" action="{{ route('participantes.contactos.destroy', [$participante, $contacto]) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('participantes.contactos.index', $participante) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>
