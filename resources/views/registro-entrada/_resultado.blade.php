{{-- El tono viene de PHP y las clases van completas: Tailwind purga las que se arman. --}}
<div role="status" @class([
    'alert mb-4 flex-col gap-1',
    'alert-success' => $entrada['tono'] === 'success',
    'alert-warning' => $entrada['tono'] === 'warning',
    'alert-danger' => $entrada['tono'] === 'danger',
])>
    <p class="text-base font-semibold">{{ $entrada['titulo'] }}</p>
    @if ($entrada['mensaje'])
        <p>{{ $entrada['mensaje'] }}</p>
    @endif
    @if ($inscripcion)
        <p class="text-2xl font-bold">{{ $inscripcion->participante->nombreCompleto() }}</p>
        <p>{{ $inscripcion->evento->nombre_evento }}</p>
        <p>Pago: {{ $inscripcion->estado_pago }} · Saldo L {{ number_format((float) $inscripcion->saldo, 2) }}</p>
    @endif
    @if ($entrada['aviso'])
        <p class="font-semibold">{{ $entrada['aviso'] }}</p>
    @endif
</div>
