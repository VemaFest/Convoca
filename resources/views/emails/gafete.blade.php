{{-- Un correo no usa el layout ni Tailwind. --}}
<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #0F172A;">
    <p>Hola, {{ $inscripcion->participante->nombres }}:</p>
    <p>Tu inscripción en <strong>{{ $inscripcion->evento->nombre_evento }}</strong> ({{ $inscripcion->evento->fecha_inicio->format('d/m/Y H:i') }}) está confirmada.</p>
    <p>Adjunto va tu entrada con el código QR. <strong>Mostrala en recepción</strong>, en el teléfono o impresa: la escanean y te entregan tu gafete.</p>
    <p><a href="{{ $enlace }}">Ver mi inscripción</a></p>
    <p>No compartás este correo: el código es tuyo y sirve una sola vez para entrar.</p>
    <p>{{ $organizacion->nombre_organizacion }}</p>
</body>
</html>
