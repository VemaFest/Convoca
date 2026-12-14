{{-- Barras horizontales: el ancho va en el SVG, no en un estilo. La cifra va escrita, así que el color no es el
     único dato. $filas: etiqueta => cantidad. --}}
@props(['filas', 'titulo', 'id'])

@php
    $total = array_sum($filas);
@endphp

<section class="card card-body" aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}" class="section-title">{{ $titulo }}</h2>
    @if ($total === 0)
        <p class="cell-empty">Sin datos todavía.</p>
    @else
        <ul class="flex flex-col gap-3">
            @foreach ($filas as $etiqueta => $cantidad)
                <li>
                    <div class="flex justify-between gap-3 text-sm"><span>{{ $etiqueta }}</span><span><strong>{{ $cantidad }}</strong> · {{ (int) round($cantidad * 100 / $total) }} %</span></div>
                    <svg viewBox="0 0 100 8" preserveAspectRatio="none" class="mt-1 h-2 w-full" aria-hidden="true">
                        <rect class="fill-surface-sunken" width="100" height="8" />
                        <rect class="fill-accent" width="{{ round($cantidad * 100 / $total, 2) }}" height="8" />
                    </svg>
                </li>
            @endforeach
        </ul>
    @endif
</section>
