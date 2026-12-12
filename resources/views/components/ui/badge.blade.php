@props(['tono' => 'neutral'])
@php
    // Clases completas: Tailwind purga las que se arman con interpolación.
    $clase = match ($tono) {
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'info' => 'badge-info',
        'danger' => 'badge-danger',
        default => 'badge-neutral',
    };
@endphp
<span {{ $attributes->class(['badge', $clase]) }}>{{ $slot }}</span>
