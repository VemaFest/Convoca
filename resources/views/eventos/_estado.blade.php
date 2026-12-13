{{-- Cuerpo de la confirmación de un cambio de estado: lo dibujan igual la página y el diálogo. Recibe $evento, $estado y $textos. --}}
<p class="mt-2 text-ink-muted">{{ $textos['consecuencia'] }}</p>

<form method="POST" action="{{ route('eventos.estado.update', $evento) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('PATCH')
    <input type="hidden" name="estado" value="{{ $estado }}">
    {{-- «Volver» y no «Cancelar»: acá «Cancelar» es una de las acciones sobre el evento. --}}
    <a href="{{ route('eventos.show', $evento) }}" class="btn btn-ghost" data-dialogo-cerrar>Volver</a>
    <button type="submit" class="btn {{ $textos['boton'] }}">{{ $textos['accion'] }}</button>
</form>
