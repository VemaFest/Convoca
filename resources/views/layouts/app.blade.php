@php
    // Enlaces del riel y del menú móvil. Cada módulo agrega los suyos acá.
    $navegacion = [
        ['nombre' => 'Panel', 'icono' => 'home', 'ruta' => 'inicio', 'activa' => 'inicio'],
    ];
    // Menú por contexto (RF-MT-15). Cambia el menú, NO la autoridad: mientras actúa dentro de una
    // organización el Superadministrador deja de ver las secciones de la plataforma, pero sus rutas
    // siguen respondiendo (es el dueño de la plataforma). Nunca se «arregla» con un 403.
    $actuandoComo = App\Support\Inquilino::actuandoComo();
    $esDeLaPlataforma = auth()->user()->esSuperadministrador() && $actuandoComo === null;
    if ($esDeLaPlataforma) {
        // Contexto de la plataforma: catálogos globales y organizaciones.
        if (auth()->user()->can('viewAny', App\Models\Plan::class)) {
            $navegacion[] = ['nombre' => 'Planes', 'icono' => 'plans', 'ruta' => 'planes.index', 'activa' => 'planes.*'];
        }
        if (auth()->user()->can('viewAny', App\Models\Organizacion::class)) {
            $navegacion[] = ['nombre' => 'Organizaciones', 'icono' => 'organizations', 'ruta' => 'organizaciones.index', 'activa' => 'organizaciones.*'];
        }
    } elseif (auth()->user()->can('viewAny', App\Models\User::class)) {
        // Contexto de una organización (la propia, o aquella en la que actúa el Superadministrador).
        // Cada módulo agrega acá sus secciones.
        $navegacion[] = ['nombre' => 'Usuarios', 'icono' => 'users', 'ruta' => 'usuarios.index', 'activa' => 'usuarios.*'];
    }
    if (! $esDeLaPlataforma && auth()->user()->can('viewAny', App\Models\Evento::class)) {
        $navegacion[] = ['nombre' => 'Eventos', 'icono' => 'calendar', 'ruta' => 'eventos.index', 'activa' => 'eventos.*'];
    }
    if (! $esDeLaPlataforma && auth()->user()->can('viewAny', App\Models\Participante::class)) {
        $navegacion[] = ['nombre' => 'Participantes', 'icono' => 'attendee', 'ruta' => 'participantes.index', 'activa' => 'participantes.*'];
    }
    if (! $esDeLaPlataforma && auth()->user()->can('viewAny', App\Models\Sede::class)) {
        $navegacion[] = ['nombre' => 'Sedes', 'icono' => 'pin', 'ruta' => 'sedes.index', 'activa' => 'sedes.*'];
    }
    if (! $esDeLaPlataforma && auth()->user()->can('viewAny', App\Models\TipoEvento::class)) {
        $navegacion[] = ['nombre' => 'Tipos de evento', 'icono' => 'tags', 'ruta' => 'tipos-evento.index', 'activa' => 'tipos-evento.*'];
    }
    if (! $esDeLaPlataforma && auth()->user()->can('ver-panel') && App\Http\Middleware\PlanConInformes::incluidos()) {
        $navegacion[] = ['nombre' => 'Informes', 'icono' => 'check', 'ruta' => 'informes.inscripciones', 'activa' => 'informes.*'];
    }
    if (! $esDeLaPlataforma && auth()->user()->can('viewAny', App\Models\AsistenciaEvento::class)) {
        $navegacion[] = ['nombre' => 'Registro de entrada', 'icono' => 'scan', 'ruta' => 'registro-entrada.index', 'activa' => 'registro-entrada.*'];
    }
    if (! $esDeLaPlataforma && ! auth()->user()->esSuperadministrador() && auth()->user()->can('viewOwn', App\Models\TareaComite::class)) {
        $navegacion[] = ['nombre' => 'Mis tareas', 'icono' => 'check', 'ruta' => 'mis-tareas', 'activa' => 'mis-tareas'];
    }
    $nombreDelContexto = $actuandoComo?->nombre_organizacion ?? config('app.name');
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
    <body class="bg-canvas text-ink" data-tema="@yield('tema')">
        <a href="#contenido" class="btn btn-primary sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50">Saltar al contenido</a>

        {{-- Armazón a todo el ancho con el riel fijo a la izquierda. El ancho máximo vive en la columna de contenido. --}}
        <div class="flex flex-col gap-4 p-4 lg:flex-row">
            {{-- Riel (≥ lg). El servidor decide si va contraído. --}}
            <aside class="hidden lg:block">
                <nav class="rail" aria-label="Principal" data-collapsed="{{ $contraido ? 'true' : 'false' }}">
                    <div class="rail-head">
                        <x-ui.org-logo :nombre="$nombreDelContexto" :size="44" class="bg-surface" />
                        <span class="rail-org">{{ $nombreDelContexto }}</span>
                    </div>

                    @foreach ($navegacion as $item)
                        <a href="{{ route($item['ruta']) }}" class="rail-link" data-tip="{{ $item['nombre'] }}"
                           @if (request()->routeIs($item['activa'])) aria-current="page" @endif>
                            <x-ui.icon :name="$item['icono']" />
                            <span class="rail-label">{{ $item['nombre'] }}</span>
                        </a>
                    @endforeach

                    <div class="mt-auto flex w-full flex-col gap-1">
                        <a href="{{ route('perfil.password') }}" class="rail-link" data-tip="Mi cuenta: cambiar contraseña"
                           @if (request()->routeIs('perfil.*')) aria-current="page" @endif>
                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center text-xs font-semibold" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="rail-label">{{ auth()->user()->name }}</span>
                        </a>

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

            {{-- Columna de contenido: todo el ancho que deja el riel, sin tope ni centrado. Los listados y las tarjetas de
                 formulario y detalle la llenan; solo la rejilla de campos de dentro lleva tope (`.field-grid`). El aviso de «actuando como» vive en el
                 layout, anclado al tope de ESTA columna (no sobre el riel), y aparece en todas las pantallas. --}}
            <div class="flex min-w-0 flex-1 flex-col gap-4">
                @include('partials.actuando-como')

                {{-- Menú móvil (< lg): funciona sin JS con details/summary. --}}
                <details class="card lg:hidden">
                    <summary class="card-body flex cursor-pointer items-center gap-3 font-semibold">
                        <x-ui.org-logo :nombre="$nombreDelContexto" :size="32" />
                        {{ $nombreDelContexto }}
                        <span class="ml-auto"><x-ui.icon name="menu" /><span class="sr-only">Menú</span></span>
                    </summary>
                    <nav class="grid grid-cols-2 gap-1 px-4 pb-4" aria-label="Principal (móvil)">
                        @foreach ($navegacion as $item)
                            <a href="{{ route($item['ruta']) }}" class="nav-link"
                               @if (request()->routeIs($item['activa'])) aria-current="page" @endif>
                                {{ $item['nombre'] }}
                            </a>
                        @endforeach
                        <a href="{{ route('perfil.password') }}" class="nav-link" @if (request()->routeIs('perfil.*')) aria-current="page" @endif>Mi contraseña</a>
                        <form method="POST" action="{{ route('logout') }}" class="contents">
                            @csrf
                            <button type="submit" class="nav-link w-full text-left">Cerrar sesión</button>
                        </form>
                    </nav>
                </details>

                <main id="contenido">
                    <x-ui.flash />
                    @yield('contenido')
                </main>
            </div>
        </div>
    </body>
</html>
