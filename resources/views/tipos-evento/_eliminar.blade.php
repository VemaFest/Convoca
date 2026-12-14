{{-- Cuerpo de la confirmación de eliminar un tipo de evento: lo dibujan igual la página y el diálogo. Recibe $tipo. --}}
@if ($enUso > 0)
    <p class="mt-2">No se puede eliminar: lo {{ $enUso === 1 ? 'usa 1 evento' : "usan {$enUso} eventos" }} sin terminar. Cambiales el tipo o mandalos a la papelera primero.</p>
    <p class="mt-6 flex justify-end">
        <a href="{{ route('tipos-evento.index') }}" class="btn btn-secondary" data-dialogo-cerrar>Entendido</a>
    </p>
@else
    <p class="mt-2 text-ink-muted">Pasa a la papelera y podés restaurarlo.</p>

    <form method="POST" action="{{ route('tipos-evento.destroy', $tipo) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
        @csrf
        @method('DELETE')
        <a href="{{ route('tipos-evento.index') }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
@endif
