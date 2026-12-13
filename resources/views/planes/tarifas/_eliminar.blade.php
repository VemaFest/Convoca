{{-- Cuerpo de la confirmación de eliminar una tarifa: lo dibujan igual la página y el diálogo. Recibe $plan, $tarifa y $usan. --}}
@if ($usan > 0)
    <p class="alert alert-danger mt-2" role="alert">
        No se puede eliminar: {{ $usan === 1 ? 'la usa 1 organización' : "la usan {$usan} organizaciones" }}. Cambiales la modalidad o el plan primero.
    </p>
    <div class="mt-6 flex justify-end">
        <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-secondary" data-dialogo-cerrar>Volver</a>
    </div>
@else
    <p class="mt-2 text-ink-muted">Del plan «{{ $plan->nombre_plan }}». Pasa a la papelera y podés restaurarla.</p>

    <form method="POST" action="{{ route('planes.tarifas.destroy', [$plan, $tarifa]) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
        @csrf
        @method('DELETE')
        <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
@endif
