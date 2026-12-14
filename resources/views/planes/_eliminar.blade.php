{{-- Cuerpo de la confirmación de eliminar un plan: lo dibujan igual la página y el diálogo. Recibe $plan y $organizaciones. --}}
@if ($organizaciones->isNotEmpty())
    <p class="alert alert-danger mt-3" role="alert">
        No se puede eliminar: {{ $organizaciones->count() === 1 ? 'lo usa 1 organización. Cambiale el plan' : "lo usan {$organizaciones->count()} organizaciones. Cambiales el plan" }} y volvé.
    </p>
    <ul class="mt-3">
        @foreach ($organizaciones->take(8) as $organizacion)
            <li class="dato">
                <span class="min-w-0 break-words">{{ $organizacion->nombre_organizacion }}</span>
                <a href="{{ route('organizaciones.edit', $organizacion) }}" class="btn-link">Cambiar plan</a>
            </li>
        @endforeach
    </ul>
    @if ($organizaciones->count() > 8)
        <p class="mt-2 text-meta text-ink-muted">Y {{ $organizaciones->count() - 8 }} más, en <a href="{{ route('organizaciones.index') }}">Organizaciones</a>.</p>
    @endif
    <div class="mt-6 flex justify-end">
        <a href="{{ route('planes.show', $plan) }}" class="btn btn-secondary" data-dialogo-cerrar>Volver</a>
    </div>
@else
    <p class="mt-2 text-ink-muted">Pasa a la papelera y deja de poder asignarse. Podés restaurarlo desde ahí, con sus tarifas.</p>

    <form method="POST" action="{{ route('planes.destroy', $plan) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
        @csrf
        @method('DELETE')
        <a href="{{ route('planes.show', $plan) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-danger">Eliminar plan</button>
    </form>
@endif
