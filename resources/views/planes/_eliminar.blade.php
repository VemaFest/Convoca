{{-- Cuerpo de la confirmación de eliminar un plan: lo dibujan igual la página y el diálogo. Recibe $plan y $usan. --}}
@if ($usan > 0)
    <p class="alert alert-danger mt-2" role="alert">
        No se puede eliminar: {{ $usan === 1 ? 'lo usa 1 organización' : "lo usan {$usan} organizaciones" }}. Cambiales el plan primero.
    </p>
    <div class="mt-6 flex justify-end">
        <a href="{{ route('planes.show', $plan) }}" class="btn btn-secondary" data-dialogo-cerrar>Volver</a>
    </div>
@else
    <p class="mt-2 text-ink-muted">Pasa a la papelera y podés restaurarlo.</p>

    <form method="POST" action="{{ route('planes.destroy', $plan) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
        @csrf
        @method('DELETE')
        <a href="{{ route('planes.show', $plan) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
@endif
