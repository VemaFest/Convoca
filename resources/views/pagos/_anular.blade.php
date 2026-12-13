{{-- Cuerpo de la confirmación, en la página y en el diálogo. Recibe $pago. --}}
<p class="mt-2 text-ink-muted">Del {{ $pago->fecha_pago->format('d/m/Y') }}. Deja de contar en el saldo y pasa a la papelera de pagos.</p>

<form method="POST" action="{{ route('pagos.destroy', $pago) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    @method('DELETE')
    <a href="{{ route('inscripciones.pagos.index', $pago->id_inscripcion) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Anular pago</button>
</form>
