{{-- El gafete que se entrega en recepción: sin QR, nueve por hoja carta vertical. Recibe $hojas (colecciones de hasta
     nueve gafetes). CSS básico, el que entiende el generador; los colores copian los tokens. --}}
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
        /* La celda es la línea de corte. Tres columnas de 192pt y tres filas de 252pt, con 18pt de margen. */
        .celda { position: absolute; width: 192pt; height: 252pt; border: 0.5pt dashed #94A3B8; text-align: center; overflow: hidden; }
        .c0 { left: 18pt; } .c1 { left: 210pt; } .c2 { left: 402pt; }
        .f0 { top: 18pt; } .f1 { top: 270pt; } .f2 { top: 522pt; }
        .barra { height: 8pt; margin: 6pt 6pt 0; background: #0B2A4A; }
        .contenido { padding: 6pt 10pt 0; }
        .logo { max-height: 34pt; max-width: 80pt; margin: 0 2pt; }
        .organizacion { margin: 3pt 0 0; font-size: 8pt; color: #475569; }
        .evento { margin: 3pt 0 0; font-size: 9pt; font-weight: bold; }
        .nombre { margin: 14pt 0 10pt; font-size: 17pt; font-weight: bold; line-height: 1.05; }
        .comite { margin: 3pt 0 0; padding: 3pt 4pt; font-size: 8.5pt; background: #EFF6FF; color: #1B4F8A; font-weight: bold; }
    </style>
</head>
<body>
    @foreach ($hojas as $hoja)
        <div class="hoja">
            @foreach ($hoja->values() as $gafete)
                <div class="celda c{{ $loop->index % 3 }} f{{ intdiv($loop->index, 3) }}">
                    <div class="barra"></div>
                    <div class="contenido">
                        @if ($gafete['logoOrganizacion'] !== null)
                            <img class="logo" src="{{ $gafete['logoOrganizacion'] }}" alt="">
                        @endif
                        @if ($gafete['logoEvento'] !== null)
                            <img class="logo" src="{{ $gafete['logoEvento'] }}" alt="">
                        @endif
                        <p class="organizacion">{{ $gafete['organizacion'] }}</p>
                        <p class="evento">{{ $gafete['evento'] }}</p>
                        <p class="nombre">{{ $gafete['nombre'] }}</p>
                        @foreach (array_slice($gafete['comites'], 0, 3) as $comite)
                            <p class="comite">{{ $comite }}</p>
                        @endforeach
                        @if (count($gafete['comites']) > 3)
                            <p class="organizacion">y {{ count($gafete['comites']) - 3 }} más</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
