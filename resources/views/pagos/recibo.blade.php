{{-- El recibo en PDF. No usa el layout ni Tailwind: el generador solo entiende CSS básico. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo n.º {{ $pago->id_pago }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color: black; }
        h1 { font-size: 16pt; margin: 0; }
        .logo { max-height: 70px; max-width: 200px; }
        .nota { color: gray; }
        table { width: 100%; margin-top: 24px; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px 4px; border-bottom: 1px solid silver; }
        th { width: 35%; font-weight: normal; color: gray; }
    </style>
</head>
<body>
    @if ($logo !== null)
        <img class="logo" src="{{ $logo }}" alt="">
    @endif
    <h1>{{ $organizacion->nombre_organizacion }}</h1>
    <p class="nota">
        {{ collect([$organizacion->correo_contacto, $organizacion->telefono])->filter()->join(' · ') }}
    </p>
    <h2>Recibo de pago n.º {{ $pago->id_pago }}</h2>

    <table>
        <tr><th>Evento</th><td>{{ $inscripcion->evento->nombre_evento }}</td></tr>
        <tr><th>Participante</th><td>{{ $inscripcion->participante->nombreCompleto() }}</td></tr>
        @if ($inscripcion->participante->identidad !== null)
            <tr><th>Identidad</th><td>{{ $inscripcion->participante->identidad }}</td></tr>
        @endif
        <tr><th>Fecha del pago</th><td>{{ $pago->fecha_pago->format('d/m/Y') }}</td></tr>
        <tr><th>Método</th><td>{{ $pago->metodo->nombre_metodo_pago }}</td></tr>
        @if ($pago->referencia !== null)
            <tr><th>Referencia</th><td>{{ $pago->referencia }}</td></tr>
        @endif
        <tr><th>Monto recibido</th><td><strong>L {{ number_format((float) $pago->monto, 2) }}</strong></td></tr>
        <tr><th>Monto de la inscripción</th><td>L {{ number_format((float) $inscripcion->monto, 2) }}</td></tr>
        <tr><th>Saldo después de este pago</th><td>L {{ number_format((float) $saldo, 2) }}</td></tr>
    </table>

    <p class="nota">Emitido el {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>
