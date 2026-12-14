{{-- La entrada con QR en PDF. No usa el layout ni Tailwind: el generador solo entiende CSS básico (diseno.md §4.11).
     Recibe $hojas (colecciones de gafetes, una por hoja) y $formato. Los colores copian los tokens.
     Es el mismo gafete del inicio de sesión: cabecera azul con la ranura del cordón, franja amarilla y talón perforado. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gafetes</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #0E1726; }
        .hoja { position: relative; width: 100%; height: 95%; page-break-after: always; }
        .hoja:last-child { page-break-after: auto; }
        .gafete { position: absolute; top: 0; text-align: center; }
        .segundo { left: 396pt; }
        /* En el lote, la credencial va centrada en su media hoja. */
        .lote .credencial { left: 56pt; top: 108pt; }
        .lote .credencial.segundo { left: 452pt; }
        .credencial { width: 283pt; font-size: 9pt; }
        .media_carta { width: 396pt; font-size: 12pt; }
        .marco { position: relative; margin: 12pt; border: 1pt solid #D5DBE3; }
        .credencial .marco { height: 370pt; }
        .media_carta .marco { height: 582pt; }
        .cabecera { background: #0B2A4A; color: #FFFFFF; padding: 7pt 10pt 8pt; }
        .ranura { width: 46pt; height: 7pt; margin: 0 auto 6pt; background: #FFFFFF; border-radius: 3.5pt; }
        .logos { margin: 0 0 3pt; padding-top: 4pt; }
        .logo { max-height: 30pt; max-width: 100pt; margin: 0 2pt; padding: 2pt; background: #FFFFFF; }
        .media_carta .logo { max-height: 50pt; max-width: 160pt; }
        .organizacion { margin: 0; font-weight: bold; }
        .franja { height: 6pt; background: #FFCC00; }
        .cuerpo { padding: 0 10pt; }
        .evento { margin: 8pt 0 0; font-size: 1.15em; font-weight: bold; color: #1B4F8A; line-height: 1.15; }
        .nombre { margin: 12pt 0 10pt; font-weight: bold; font-size: 1.9em; line-height: 1.05; }
        .qr { width: 150pt; height: 150pt; }
        .media_carta .qr { width: 230pt; height: 230pt; }
        .media_carta .nombre { margin: 26pt 0 22pt; }
        .talon { position: absolute; bottom: 0; left: 0; right: 0; border-top: 1.5pt dashed #6B7789; padding: 6pt 0 7pt; }
        .tipo { font-weight: bold; font-size: 1.15em; }
        .fecha { color: #3D4A5C; }
    </style>
</head>
<body>
    @foreach ($hojas as $hoja)
        <div class="hoja {{ ($lote ?? false) ? 'lote' : '' }}">
            @foreach ($hoja->values() as $gafete)
                <div class="gafete {{ $formato }} {{ $loop->first ? '' : 'segundo' }}">
                    <div class="marco">
                        <div class="cabecera">
                            <div class="ranura"></div>
                            @if ($gafete['logoOrganizacion'] !== null || $gafete['logoEvento'] !== null)
                                <p class="logos">
                                    @if ($gafete['logoOrganizacion'] !== null)
                                        <img class="logo" src="{{ $gafete['logoOrganizacion'] }}" alt="">
                                    @endif
                                    @if ($gafete['logoEvento'] !== null)
                                        <img class="logo" src="{{ $gafete['logoEvento'] }}" alt="">
                                    @endif
                                </p>
                            @endif
                            <p class="organizacion">{{ $gafete['organizacion'] }}</p>
                        </div>
                        <div class="franja"></div>
                        <div class="cuerpo">
                            <p class="evento">{{ $gafete['evento'] }}</p>
                            <p class="nombre">{{ $gafete['nombre'] }}</p>
                            <img class="qr" src="{{ $gafete['qr'] }}" alt="Código QR">
                        </div>
                        <div class="talon">
                            <span class="tipo">Participante</span>
                            <span class="fecha">· {{ $gafete['fecha'] }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
