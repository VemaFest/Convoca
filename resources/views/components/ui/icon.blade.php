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
        @case('organizations')
            <path d="M4 21V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v16" /><path d="M14 10h5a1 1 0 0 1 1 1v10" /><path d="M3 21h18" /><path d="M8 8h2" /><path d="M8 12h2" /><path d="M8 16h2" />
            @break
        @case('users')
            <circle cx="9" cy="8" r="3.5" /><path d="M2.5 20a6.5 6.5 0 0 1 13 0" /><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8" /><path d="M18 14a6.5 6.5 0 0 1 3.5 6" />
            @break
        @case('attendee')
            <rect x="5" y="3" width="14" height="18" rx="2" /><circle cx="12" cy="11" r="2.5" /><path d="M8.5 17.5a3.5 3.5 0 0 1 7 0" /><path d="M10 6h4" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18" /><path d="M8 3v4" /><path d="M16 3v4" />
            @break
        @case('pin')
            <path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21Z" /><circle cx="12" cy="9.5" r="2.5" />
            @break
        @case('tags')
            <path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9Z" /><circle cx="8" cy="8" r="1.4" />
            @break
        @case('scan')
            <path d="M4 8V5a1 1 0 0 1 1-1h3" /><path d="M16 4h3a1 1 0 0 1 1 1v3" /><path d="M20 16v3a1 1 0 0 1-1 1h-3" /><path d="M8 20H5a1 1 0 0 1-1-1v-3" /><path d="M4 12h16" />
            @break
        @case('check')
            <rect x="3" y="3" width="18" height="18" rx="2" /><path d="m8 12 3 3 5-6" />
            @break
        @case('menu')
            <path d="M4 7h16" /><path d="M4 12h16" /><path d="M4 17h16" />
            @break
    @endswitch
</svg>
