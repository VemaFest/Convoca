@php
    // Enlaces del riel y del menú móvil. Cada módulo agrega los suyos acá.
    $navegacion = [
        ['nombre' => 'Panel', 'icono' => 'home', 'ruta' => 'inicio', 'activa' => 'inicio'],
    ];
    $contraido = (bool) session('menu_contraido', false);
@endphp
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
        <a href="#contenido" class="btn btn-primary sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50">Saltar al contenido</a>

        <div class="mx-auto flex max-w-shell flex-col gap-4 p-4 lg:flex-row">
            {{-- Riel (≥ lg). El servidor decide si va contraído. --}}
            <aside class="hidden lg:block">
                <nav class="rail" aria-label="Principal" data-collapsed="{{ $contraido ? 'true' : 'false' }}">
                    <div class="rail-head">
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-control bg-surface text-lg font-bold text-ink" aria-hidden="true">C</span>
                        <span class="rail-org">{{ config('app.name') }}</span>
                    </div>

                    @foreach ($navegacion as $item)
                        <a href="{{ route($item['ruta']) }}" class="rail-link" data-tip="{{ $item['nombre'] }}"
                           @if (request()->routeIs($item['activa'])) aria-current="page" @endif>
                            <x-ui.icon :name="$item['icono']" />
                            <span class="rail-label">{{ $item['nombre'] }}</span>
                        </a>
                    @endforeach

                    <div class="mt-auto flex w-full flex-col gap-1">
                        <p class="rail-link cursor-default" data-tip="{{ auth()->user()->name }}">
                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center text-xs font-semibold" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="rail-label">{{ auth()->user()->name }}</span>
                        </p>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rail-link" data-tip="Cerrar sesión">
                                <x-ui.icon name="logout" />
                                <span class="rail-label">Cerrar sesión</span>
                            </button>
                        </form>

                        <form method="POST" action="{{ route('preferencias.menu') }}">
                            @csrf
                            <button type="submit" class="rail-link rail-toggle" data-tip="Expandir menú"
                                    aria-expanded="{{ $contraido ? 'false' : 'true' }}">
                                <x-ui.icon name="collapse" />
                                <span class="rail-label">{{ $contraido ? 'Expandir menú' : 'Contraer menú' }}</span>
                            </button>
                        </form>
                    </div>
                </nav>
            </aside>

            {{-- Menú móvil (< lg): funciona sin JS con details/summary. --}}
            <details class="card lg:hidden">
                <summary class="card-body flex cursor-pointer items-center gap-3 font-semibold">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-control bg-primary text-white" aria-hidden="true">C</span>
                    {{ config('app.name') }}
                    <span class="ml-auto"><x-ui.icon name="menu" /><span class="sr-only">Menú</span></span>
                </summary>
                <nav class="grid grid-cols-2 gap-1 px-4 pb-4" aria-label="Principal (móvil)">
                    @foreach ($navegacion as $item)
                        <a href="{{ route($item['ruta']) }}" class="nav-link"
                           @if (request()->routeIs($item['activa'])) aria-current="page" @endif>
                            {{ $item['nombre'] }}
                        </a>
                    @endforeach
                    <form method="POST" action="{{ route('logout') }}" class="contents">
                        @csrf
                        <button type="submit" class="nav-link w-full text-left">Cerrar sesión</button>
                    </form>
                </nav>
            </details>

            <main id="contenido" class="min-w-0 flex-1">
                <div class="mx-auto max-w-page">
                    @yield('contenido')
                </div>
            </main>
        </div>
    </body>
</html>
