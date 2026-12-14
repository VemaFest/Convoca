{{-- La barra segmentada de estados. Cada uno conserva el color de su insignia (diseno.md §2). --}}
@props(['estados', 'id' => 'estados'])

@php
    $total = array_sum($estados);
    // Las clases van escritas completas: Tailwind no genera las que se arman por partes.
    $colores = ['Confirmadas' => 'fill-success-fg', 'Pendientes' => 'fill-warning-fg', 'Lista de espera' => 'fill-info-fg'];
    $x = 0;
@endphp

<section class="card card-body" aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}" class="section-title">Estado de las inscripciones</h2>
    @if ($total === 0)
        <p class="cell-empty">Sin inscripciones todavía.</p>
    @else
        <svg viewBox="0 0 100 8" preserveAspectRatio="none" class="h-3 w-full" aria-hidden="true">
            @foreach ($estados as $nombre => $cantidad)
                @php($ancho = round($cantidad * 100 / $total, 2))
                <rect class="{{ $colores[$nombre] }}" x="{{ $x }}" width="{{ $ancho }}" height="8" />
                @php($x += $ancho)
            @endforeach
        </svg>
        <ul class="mt-3 flex flex-wrap gap-4 text-sm">
            @foreach ($estados as $nombre => $cantidad)
                <li class="flex items-center gap-2">
                    <svg viewBox="0 0 8 8" class="size-3" aria-hidden="true"><rect class="{{ $colores[$nombre] }}" width="8" height="8" /></svg>
                    {{ $nombre }} <strong>{{ $cantidad }}</strong>
                </li>
            @endforeach
        </ul>
    @endif
</section>
