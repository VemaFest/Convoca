{{-- El informe en PDF. CSS básico, el que entiende el generador; los colores copian los tokens. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        @page { margin: 28pt 28pt 40pt; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #0E1726; }
        .cabecera { width: 100%; border-collapse: collapse; background: #0B2A4A; color: #FFFFFF; }
        .cabecera td { padding: 10pt 12pt; vertical-align: middle; }
        .organizacion { margin: 0; font-size: 9pt; font-weight: bold; }
        h1 { margin: 2pt 0 0; font-size: 17pt; line-height: 1.1; }
        .logo { max-height: 38pt; max-width: 130pt; padding: 3pt; background: #FFFFFF; }
        .franja { height: 5pt; background: #FFCC00; }
        .meta { margin: 8pt 0 0; color: #3D4A5C; }
        .meta strong { color: #0E1726; }
        .resumen { margin-top: 8pt; border-collapse: separate; border-spacing: 0; }
        .resumen td { padding: 6pt 14pt; border: 0.75pt solid #D5DBE3; }
        .resumen .cifra { display: block; margin-top: 1pt; font-size: 13pt; font-weight: bold; }
        .datos { width: 100%; margin-top: 10pt; border-collapse: collapse; }
        .datos th { text-align: left; border-bottom: 2pt solid #0E1726; padding: 4pt 5pt; color: #3D4A5C; }
        .datos td { border-bottom: 0.5pt solid #D5DBE3; padding: 4pt 5pt; vertical-align: top; }
        .datos tr.par td { background: #F7F8FA; }
        .datos th.num, .datos td.num { text-align: right; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .pie { position: fixed; bottom: -26pt; left: 0; right: 0; border-top: 0.5pt solid #D5DBE3; padding-top: 4pt; color: #566274; }
        .pie .pagina { float: right; }
        .pie .pagina:after { content: "Página " counter(page); }
    </style>
</head>
<body>
    <div class="pie"><span class="pagina"></span>Generado el {{ $fecha }} por {{ $usuario }}</div>

    <table class="cabecera">
        <tr>
            <td>
                <p class="organizacion">{{ $organizacion }}</p>
                <h1>{{ $titulo }}</h1>
            </td>
            @if ($logo !== null)
                <td style="text-align: right;"><img class="logo" src="{{ $logo }}" alt=""></td>
            @endif
        </tr>
    </table>
    <div class="franja"></div>

    @if ($filtros !== [])
        <p class="meta">
            @foreach ($filtros as $etiqueta => $valor)
                {{ $etiqueta }}: <strong>{{ $valor }}</strong>{{ $loop->last ? '' : '  ·  ' }}
            @endforeach
        </p>
    @endif

    <table class="resumen">
        <tr>
            <td>Filas<span class="cifra">{{ count($filas) }}</span></td>
            @foreach ($totales as $etiqueta => $valor)
                <td>{{ $etiqueta }}<span class="cifra">L {{ number_format($valor, 2) }}</span></td>
            @endforeach
        </tr>
    </table>

    <table class="datos">
        <thead>
            <tr>
                @foreach ($columnas as $columna)
                    <th @class(['num' => isset($filas[0]) && is_float(array_values($filas[0])[$loop->index])])>{{ $columna }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr @class(['par' => $loop->even])>
                    @foreach ($fila as $valor)
                        <td @class(['num' => is_float($valor)])>{{ is_float($valor) ? number_format($valor, 2) : $valor }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columnas) }}">Sin resultados con esos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
