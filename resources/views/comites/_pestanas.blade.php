{{-- Las dos pestañas del comité (diseño §4.9): enlaces a rutas. Recibe $comite. --}}
<nav class="tabs" aria-label="Secciones del comité">
    <a href="{{ route('comites.show', $comite) }}" class="tab" @if (request()->routeIs('comites.show')) aria-current="page" @endif>Equipo</a>
    @can('viewAny', App\Models\TareaComite::class)
        <a href="{{ route('comites.tareas.index', $comite) }}" class="tab" @if (request()->routeIs('comites.tareas.*')) aria-current="page" @endif>Tareas</a>
    @endcan
</nav>
