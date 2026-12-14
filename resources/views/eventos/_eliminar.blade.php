{{-- Cuerpo de la confirmación de eliminar un evento: lo dibujan igual la página y el diálogo. Recibe $evento. --}}
<p class="mt-2 text-ink-muted">Deja de verse en el portal público y pasa a la papelera; podés restaurarlo.</p>
@if ($confirmados > 0)
    <p class="mt-2 text-ink-muted">{{ $confirmados === 1 ? 'Su inscripción confirmada se conserva.' : "Sus {$confirmados} inscripciones confirmadas se conservan." }}</p>
@endif

<form method="POST" action="{{ route('eventos.destroy', $evento) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('eventos.index') }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>
