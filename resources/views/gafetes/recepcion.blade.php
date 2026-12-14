{{-- El gafete que se entrega en recepción: sin QR, nueve por hoja carta vertical. Recibe $hojas (colecciones de hasta
     nueve gafetes). CSS básico, el que entiende el generador; los colores copian los tokens. --}}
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
        /* La celda es la línea de corte. Tres columnas de 192pt y tres filas de 252pt, con 18pt de margen. */
        .celda { position: absolute; width: 192pt; height: 252pt; border: 0.5pt dashed #94A3B8; text-align: center; overflow: hidden; }
        .c0 { left: 18pt; } .c1 { left: 210pt; } .c2 { left: 402pt; }
        .f0 { top: 18pt; } .f1 { top: 270pt; } .f2 { top: 522pt; }
        .cabecera { margin: 5pt 5pt 0; background: #0B2A4A; color: #FFFFFF; padding: 5pt 6pt 6pt; }
        .ranura { width: 34pt; height: 5pt; margin: 0 auto 4pt; background: #FFFFFF; border-radius: 2.5pt; }
        .logos { margin: 0 0 2pt; padding-top: 3pt; }
        .logo { max-height: 22pt; max-width: 66pt; margin: 0 2pt; padding: 1.5pt; background: #FFFFFF; }
        .organizacion { margin: 0; font-size: 8pt; font-weight: bold; }
        .franja { height: 5pt; margin: 0 5pt; background: #FFCC00; }
        .contenido { padding: 0 9pt; }
        .evento { margin: 5pt 0 0; font-size: 8.5pt; font-weight: bold; color: #1B4F8A; }
        .nombre { margin: 12pt 0 8pt; font-size: 17pt; font-weight: bold; line-height: 1.05; }
        /* Un nombre largo no puede empujar los comités fuera de la celda. */
        .nombre.largo { margin: 6pt 0 4pt; font-size: 13pt; }
        .comite { margin: 2pt 0 0; padding: 1.5pt 4pt; font-size: 7.5pt; background: #E3EBF5; color: #0B2A4A; font-weight: bold; }
        .mas { margin: 2pt 0 0; font-size: 7.5pt; color: #3D4A5C; }
        .talon { position: absolute; bottom: 5pt; left: 5pt; width: 182pt; border-top: 1pt dashed #6B7789; padding-top: 4pt; font-size: 9pt; font-weight: bold; }
    </style>
</head>
<body>
    @foreach ($hojas as $hoja)
        <div class="hoja">
            @foreach ($hoja->values() as $gafete)
                <div class="celda c{{ $loop->index % 3 }} f{{ intdiv($loop->index, 3) }}">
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
                    <div class="contenido">
                        <p class="evento">{{ $gafete['evento'] }}</p>
                        <p class="nombre {{ mb_strlen($gafete['nombre']) > 24 ? 'largo' : '' }}">{{ $gafete['nombre'] }}</p>
                        @foreach (array_slice($gafete['comites'], 0, 2) as $comite)
                            <p class="comite">{{ $comite }}</p>
                        @endforeach
                        @if (count($gafete['comites']) > 2)
                            <p class="mas">y {{ count($gafete['comites']) - 2 }} más</p>
                        @endif
                    </div>
                    <div class="talon">{{ $gafete['comites'] === [] ? 'Participante' : 'Equipo' }}</div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
