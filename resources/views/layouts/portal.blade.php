<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('titulo') · {{ $organizacion->nombre_organizacion }}</title>
        @yield('cabecera')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="portal">
        <header class="portal-barra">
            <div class="portal-ancho @yield('ancho', 'max-w-form') flex items-center gap-3 py-2.5">
                <x-ui.org-logo :path="$organizacion->logo_path" :nombre="$organizacion->nombre_organizacion" :size="40" />
                <a href="{{ route('portal.cartelera', $organizacion->slug) }}" class="portal-nombre">{{ $organizacion->nombre_organizacion }}</a>
            </div>
        </header>

        <main class="portal-ancho @yield('ancho', 'max-w-form') flex flex-1 flex-col gap-6 py-8 sm:py-10">
            <x-ui.flash />
            @yield('contenido')
        </main>

        <footer class="portal-ancho @yield('ancho', 'max-w-form') pb-4 text-meta text-ink-muted">
            <p class="border-t border-border pt-4">Inscripciones gestionadas con {{ config('app.name') }}.</p>
        </footer>
    </body>
</html>
