<p class="mt-2 text-sm text-ink-muted">{{ $asistencia->inscripcion->participante->nombreCompleto() }} vuelve a figurar como Ausente. Si se registra de nuevo, se restaura esta entrada.</p>
<form method="POST" action="{{ route('asistencias.destroy', $asistencia) }}" class="mt-4 flex flex-wrap justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('eventos.asistencia', $asistencia->inscripcion->id_evento) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Anular entrada</button>
</form>
