{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $participante. --}}
<p class="mt-2 text-ink-muted">Pasa a la papelera y podés restaurarlo.</p>

<form method="POST" action="{{ route('participantes.destroy', $participante) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('participantes.index') }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>
