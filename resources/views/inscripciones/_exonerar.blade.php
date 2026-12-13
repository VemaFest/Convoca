{{-- Formulario de exoneración, en la página y en el diálogo. Recibe $inscripcion. --}}
<form method="POST" action="{{ route('inscripciones.exonerar', $inscripcion) }}" novalidate>
    @csrf
    <p class="mb-4 text-ink-muted">El monto pasa de L {{ number_format((float) $inscripcion->monto, 2) }} a cero.</p>

    <x-ui.field name="observaciones" label="Motivo" required>
        <input id="observaciones" name="observaciones" type="text" class="input" maxlength="255" required value="{{ old('observaciones', $inscripcion->observaciones) }}"
               @error('observaciones') aria-invalid="true" aria-describedby="observaciones-error" @enderror>
    </x-ui.field>

    <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
        <a href="{{ route('inscripciones.show', $inscripcion) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-primary">Exonerar</button>
    </div>
</form>
