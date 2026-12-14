<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('titulo') · {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="acceso">
        <main class="acceso-escena">
            <div>
                <p class="acceso-marca">
                    <span class="acceso-sello" aria-hidden="true">{{ Str::substr(config('app.name'), 0, 1) }}</span>
                    {{ config('app.name') }}
                </p>
                <p class="acceso-titular">Cada persona con su entrada.</p>
                <p class="acceso-texto">Organizá el evento, inscribí, cobrá y recibí a la gente con el gafete en la mano.</p>
            </div>

            <div class="gafete">
                <div class="gafete-cinta" aria-hidden="true"></div>

                @yield('contenido')

                <p class="gafete-talon">
                    <span class="gafete-tipo">Personal del evento</span>
                    <span>Acceso con usuario</span>
                </p>
            </div>
        </main>
    </body>
</html>
