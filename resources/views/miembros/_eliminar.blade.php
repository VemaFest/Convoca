{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $miembro. --}}
<p class="mt-2 text-ink-muted">Pasa a la papelera del comité. Sigue entre tus participantes.</p>
@php $aCargo = $miembro->tareas()->count(); @endphp
@if ($aCargo > 0)
    <p class="mt-2 text-ink-muted">{{ $aCargo === 1 ? 'La tarea que tiene a cargo queda' : "Las {$aCargo} tareas que tiene a cargo quedan" }} sin responsable.</p>
@endif

<form method="POST" action="{{ route('miembros.destroy', $miembro) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('comites.show', $miembro->id_comite) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Quitar</button>
</form>
