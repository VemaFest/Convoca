@props(['path' => null, 'nombre', 'size' => 40])
@php
    $tamano = match ((int) $size) {
        32 => 'h-8 w-8',
        44 => 'h-11 w-11',
        64 => 'h-16 w-16',
        96 => 'h-24 w-24',
        default => 'h-10 w-10',
    };
    $iniciales = Str::of($nombre)->explode(' ')->filter()->take(2)
        ->map(fn ($palabra) => Str::upper(Str::substr($palabra, 0, 1)))->join('');
@endphp
<span {{ $attributes->class(['org-logo', $tamano, 'org-logo-fallback' => ! $path]) }}>
    @if ($path)
        <img src="{{ Storage::url($path) }}" alt="Logo de {{ $nombre }}">
    @else
        <span aria-hidden="true">{{ $iniciales }}</span>
        <span class="sr-only">{{ $nombre }}</span>
    @endif
</span>
