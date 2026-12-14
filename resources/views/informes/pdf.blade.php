{{-- El informe en PDF. CSS básico, el que entiende el generador; los colores copian los tokens. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        @page { margin: 28pt; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #0F172A; }
        h1 { margin: 2pt 0; font-size: 14pt; }
        .logo { float: right; max-height: 40pt; max-width: 140pt; }
        .organizacion { margin: 0; font-size: 10pt; font-weight: bold; }
        .meta { margin: 0; color: #475569; }
        table { width: 100%; margin-top: 10pt; border-collapse: collapse; }
        th { text-align: left; border-bottom: 1.5pt solid #0B2A4A; padding: 3pt; }
        td { border-bottom: 0.5pt solid #E2E8F0; padding: 3pt; vertical-align: top; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .totales { margin-top: 8pt; }
    </style>
</head>
<body>
    @if ($logo !== null)
        <img class="logo" src="{{ $logo }}" alt="">
    @endif
    <p class="organizacion">{{ $organizacion }}</p>
    <h1>{{ $titulo }}</h1>
    @foreach ($filtros as $etiqueta => $valor)
        <p class="meta">{{ $etiqueta }}: {{ $valor }}</p>
    @endforeach
    <p class="meta">Generado el {{ $fecha }} por {{ $usuario }} · {{ count($filas) }} filas</p>

    <table>
        <thead>
            <tr>
                @foreach ($columnas as $columna)
                    <th>{{ $columna }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>
                    @foreach ($fila as $valor)
                        <td>{{ is_float($valor) ? number_format($valor, 2) : $valor }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columnas) }}">Sin resultados con esos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>

    @foreach ($totales as $etiqueta => $valor)
        <p class="totales">{{ $etiqueta }}: <strong>L {{ number_format($valor, 2) }}</strong></p>
    @endforeach
</body>
</html>
