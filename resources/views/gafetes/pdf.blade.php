{{-- El gafete en PDF. No usa el layout ni Tailwind: el generador solo entiende CSS básico (diseno.md §4.11).
     Recibe $hojas (colecciones de gafetes, una por hoja) y $formato. Los colores copian los tokens. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Gafetes</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #0F172A; }
        .hoja { position: relative; width: 100%; height: 95%; page-break-after: always; }
        .hoja:last-child { page-break-after: auto; }
        .gafete { position: absolute; top: 0; text-align: center; }
        .segundo { left: 396pt; }
        /* En el lote, la credencial va centrada en su media hoja. */
        .lote .credencial { left: 56pt; top: 108pt; }
        .lote .credencial.segundo { left: 452pt; }
        .credencial { width: 283pt; font-size: 9pt; }
        .media_carta { width: 396pt; font-size: 12pt; }
        .marco { margin: 12pt; border: 1pt solid #E2E8F0; border-top: 8pt solid #0B2A4A; padding: 10pt; }
        .credencial .marco { height: 344pt; }
        .media_carta .marco { height: 556pt; }
        .logo-organizacion { max-height: 40pt; max-width: 160pt; }
        .logo-evento { max-height: 48pt; max-width: 170pt; margin-top: 8pt; }
        .media_carta .logo-organizacion { max-height: 60pt; max-width: 220pt; }
        .media_carta .logo-evento { max-height: 80pt; max-width: 260pt; }
        .organizacion { margin: 4pt 0 0; color: #475569; }
        .evento { margin: 6pt 0 0; font-weight: bold; font-size: 1.2em; }
        .fecha { margin: 2pt 0 0; color: #475569; }
        .nombre { margin: 14pt 0 10pt; font-weight: bold; font-size: 1.9em; line-height: 1.1; }
        .qr { width: 130pt; height: 130pt; }
        .media_carta .qr { width: 220pt; height: 220pt; }
    </style>
</head>
<body>
    @foreach ($hojas as $hoja)
        <div class="hoja {{ ($lote ?? false) ? 'lote' : '' }}">
            @foreach ($hoja->values() as $gafete)
                <div class="gafete {{ $formato }} {{ $loop->first ? '' : 'segundo' }}">
                    <div class="marco">
                        @if ($gafete['logoOrganizacion'] !== null)
                            <img class="logo-organizacion" src="{{ $gafete['logoOrganizacion'] }}" alt="">
                        @endif
                        <p class="organizacion">{{ $gafete['organizacion'] }}</p>
                        @if ($gafete['logoEvento'] !== null)
                            <img class="logo-evento" src="{{ $gafete['logoEvento'] }}" alt="">
                        @endif
                        <p class="evento">{{ $gafete['evento'] }}</p>
                        <p class="fecha">{{ $gafete['fecha'] }}</p>
                        <p class="nombre">{{ $gafete['nombre'] }}</p>
                        <img class="qr" src="{{ $gafete['qr'] }}" alt="Código QR">
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
