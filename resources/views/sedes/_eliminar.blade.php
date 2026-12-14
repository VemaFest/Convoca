{{-- Cuerpo de la confirmación de eliminar una sede: lo dibujan igual la página y el diálogo. Recibe $sede. --}}
@if ($enUso > 0)
    <p class="mt-2">No se puede eliminar: la {{ $enUso === 1 ? 'usa 1 evento' : "usan {$enUso} eventos" }} sin terminar. Cambiales la sede o mandalos a la papelera primero.</p>
    <p class="mt-6 flex justify-end">
        <a href="{{ route('sedes.index') }}" class="btn btn-secondary" data-dialogo-cerrar>Entendido</a>
    </p>
@else
    <p class="mt-2 text-ink-muted">Pasa a la papelera y podés restaurarla.</p>

    <form method="POST" action="{{ route('sedes.destroy', $sede) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
        @csrf
        @method('DELETE')
        <a href="{{ route('sedes.index') }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
@endif
