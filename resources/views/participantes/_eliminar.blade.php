{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $participante, $activas y $comites. --}}
@if ($activas > 0 || $comites > 0)
    <p class="mt-2">No se puede eliminar todavía:</p>
    <ul class="mt-2 list-disc pl-5 text-ink-muted">
        @if ($activas > 0)
            <li>Tiene {{ $activas === 1 ? '1 inscripción activa' : "{$activas} inscripciones activas" }} en eventos sin terminar. Cancelá o mandá a la papelera primero.</li>
        @endif
        @if ($comites > 0)
            <li>Está en {{ $comites === 1 ? '1 comité' : "{$comites} comités" }} de eventos sin terminar. Sacá a esa persona del equipo primero.</li>
        @endif
    </ul>
    <p class="mt-6 flex justify-end">
        <a href="{{ route('participantes.show', $participante) }}" class="btn btn-secondary" data-dialogo-cerrar>Entendido</a>
    </p>
@else
    <p class="mt-2 text-ink-muted">Pasa a la papelera y podés restaurarlo. Sus contactos y su historial se conservan.</p>

    <form method="POST" action="{{ route('participantes.destroy', $participante) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
        @csrf
        @method('DELETE')
        <a href="{{ route('participantes.index') }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-danger">Eliminar</button>
    </form>
@endif
