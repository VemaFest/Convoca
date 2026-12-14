{{-- Barras por día, dibujadas en el servidor: llegan hechas y no necesitan JS. El último día (hoy) va resaltado.
     $serie: fecha 'Y-m-d' => cantidad, en orden y sin huecos. Los textos van en HTML: en SVG se encogerían en el teléfono. --}}
@props(['serie', 'titulo', 'id'])

@php
    $valores = array_values($serie);
    $fechas = array_map(fn (string $fecha): string => Illuminate\Support\Carbon::parse($fecha)->format('d/m'), array_keys($serie));
    $maximo = max([1, ...$valores]);
    $total = array_sum($valores);
    $ancho = 600 / max(1, count($valores));
    $resumen = $total === 0
        ? 'Sin inscripciones en el periodo.'
        : sprintf('Entre %s y %s: %d inscripciones, máximo %d en un día, promedio %.1f por día.', reset($fechas), end($fechas), $total, max($valores), $total / count($valores));
@endphp

<section class="card card-body" aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}" class="section-title">{{ $titulo }}</h2>
    <p class="text-meta text-ink-muted">{{ $resumen }}</p>
    @if ($total === 0)
        <p class="mt-2">Aparecen acá a medida que la gente se inscribe desde el portal o las cargás en un evento.</p>
    @else
        <p class="mt-3 text-xs text-ink-subtle" aria-hidden="true">máximo {{ $maximo }}</p>
        <svg viewBox="0 0 600 160" preserveAspectRatio="none" class="h-40 w-full border-t border-border" role="img" aria-label="{{ $resumen }}">
            @foreach ($valores as $i => $valor)
                <rect class="{{ $loop->last ? 'barra barra-hoy' : 'barra' }}" x="{{ round($i * $ancho + 2, 2) }}" y="{{ round(160 - ($valor / $maximo) * 160, 2) }}"
                      width="{{ round($ancho - 4, 2) }}" height="{{ round(($valor / $maximo) * 160, 2) }}"><title>{{ $fechas[$i] }}: {{ $valor }}</title></rect>
            @endforeach
            <line x1="0" y1="159.5" x2="600" y2="159.5" class="stroke-ink" />
        </svg>
        <div class="mt-1 flex justify-between text-xs text-ink-subtle"><span>{{ reset($fechas) }}</span><span>{{ $fechas[intdiv(count($fechas), 2)] }}</span><span>hoy {{ end($fechas) }}</span></div>
    @endif
</section>
