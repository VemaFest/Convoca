<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('titulo') · {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas text-ink">
        <main class="mx-auto flex min-h-screen w-full max-w-sm flex-col justify-center gap-6 px-4 py-8">
            <p class="flex items-center gap-3 text-lg font-bold">
                <x-ui.org-logo :nombre="config('app.name')" :size="44" />
                {{ config('app.name') }}
            </p>

            @yield('contenido')
        </main>
    </body>
</html>
