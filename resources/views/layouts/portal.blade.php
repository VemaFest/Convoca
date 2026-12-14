<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('titulo') · {{ $organizacion->nombre_organizacion }}</title>
        @yield('cabecera')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas text-ink">
        <header class="border-b border-border bg-surface">
            <div class="mx-auto flex w-full max-w-form items-center gap-3 px-4 py-4">
                <x-ui.org-logo :path="$organizacion->logo_path" :nombre="$organizacion->nombre_organizacion" :size="44" />
                <a href="{{ route('portal.cartelera', $organizacion->slug) }}" class="inline-flex min-h-control items-center text-lg font-bold">{{ $organizacion->nombre_organizacion }}</a>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-form flex-col gap-6 px-4 py-8">
            <x-ui.flash />
            @yield('contenido')
        </main>

        <footer class="mx-auto w-full max-w-form px-4 pb-8 text-meta text-ink-muted">
            Inscripciones gestionadas con {{ config('app.name') }}.
        </footer>
    </body>
</html>
