{{-- Cuerpo de la confirmación de suspender una organización: lo dibujan igual la página y el diálogo. Recibe $organizacion. --}}
<p class="mt-2 text-ink-muted">Sus usuarios no podrán entrar y su portal público dejará de mostrarse. Los datos se conservan y podés activarla de nuevo cuando quieras.</p>

<form method="POST" action="{{ route('organizaciones.estado', $organizacion) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('PATCH')
    <input type="hidden" name="activa" value="0">
    <a href="{{ route('organizaciones.index') }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Suspender</button>
</form>
