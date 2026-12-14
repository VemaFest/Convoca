{{-- Una serie por día, dibujada en el servidor: llega hecha y no necesita JS (diseno.md §4.10).
     $serie: fecha 'Y-m-d' => cantidad, en orden y sin huecos. --}}
@props(['serie', 'titulo', 'id'])

@php
    $valores = array_values($serie);
    $fechas = array_map(fn (string $fecha): string => Illuminate\Support\Carbon::parse($fecha)->format('d/m'), array_keys($serie));
    $maximo = max([1, ...$valores]);
    $total = array_sum($valores);
    $paso = count($valores) > 1 ? 580 / (count($valores) - 1) : 0;
    $puntos = [];
    foreach ($valores as $i => $valor) {
        $puntos[] = [round(10 + $i * $paso, 1), round(190 - ($valor / $maximo) * 180, 1)];
    }
    $resumen = $total === 0
        ? 'Sin inscripciones en el periodo.'
        : (count($valores) === 1 ? sprintf($total === 1 ? '%d inscripción, el %s.' : '%d inscripciones, todas el %s.', $total, reset($fechas)).' La gráfica aparece cuando haya más de un día.' : sprintf('Entre %s y %s: %d inscripciones, máximo %d en un día, promedio %.1f por día.', reset($fechas), end($fechas), $total, max($valores), $total / count($valores)));
@endphp

<section class="card card-body" aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}" class="section-title">{{ $titulo }}</h2>
    <p class="mb-2 text-meta text-ink-muted">{{ $resumen }}</p>
    @if ($total > 0 && count($valores) > 1)
        <svg viewBox="0 0 600 200" class="h-auto w-full" role="img" aria-label="{{ $resumen }}">
            <g class="stroke-border" stroke-dasharray="4 4">
                <line x1="10" y1="10" x2="590" y2="10" /><line x1="10" y1="100" x2="590" y2="100" /><line x1="10" y1="190" x2="590" y2="190" />
            </g>
            <polyline class="stroke-accent" fill="none" stroke-width="2.5" stroke-linejoin="round"
                points="{{ implode(' ', array_map(fn (array $p): string => $p[0].','.$p[1], $puntos)) }}" />
            @foreach ($puntos as $i => [$x, $y])
                <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $valores[$i] === max($valores) ? 5 : 3 }}" class="fill-ink"><title>{{ $fechas[$i] }}: {{ $valores[$i] }}</title></circle>
            @endforeach
        </svg>
        <div class="flex justify-between text-meta text-ink-subtle"><span>{{ reset($fechas) }}</span><span>máximo {{ max($valores) }}</span><span>{{ end($fechas) }}</span></div>
    @endif
</section>
