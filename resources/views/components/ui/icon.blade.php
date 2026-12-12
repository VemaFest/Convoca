@props(['name'])
{{-- Íconos del riel: SVG en línea, 20 px, trazo de 1.8 px. El tamaño lo da `.rail-link svg`. --}}
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"
     {{ $attributes->class(['h-5', 'w-5']) }}>
    @switch($name)
        @case('home')
            <path d="M3 10.5 12 3l9 7.5" /><path d="M5 9.5V20h14V9.5" /><path d="M10 20v-6h4v6" />
            @break
        @case('logout')
            <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" /><path d="M10 17l-5-5 5-5" /><path d="M5 12h11" />
            @break
        @case('collapse')
            <path d="m11 17-5-5 5-5" /><path d="m18 17-5-5 5-5" />
            @break
        @case('plans')
            <path d="m12 3 9 5-9 5-9-5 9-5Z" /><path d="m3 13 9 5 9-5" />
            @break
        @case('catalog')
            <rect x="3" y="3" width="7" height="7" rx="1.5" /><rect x="14" y="3" width="7" height="7" rx="1.5" /><rect x="3" y="14" width="7" height="7" rx="1.5" /><rect x="14" y="14" width="7" height="7" rx="1.5" />
            @break
        @case('menu')
            <path d="M4 7h16" /><path d="M4 12h16" /><path d="M4 17h16" />
            @break
    @endswitch
</svg>
