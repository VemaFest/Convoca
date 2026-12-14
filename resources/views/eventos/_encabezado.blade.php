{{-- Encabezado común de las pantallas de un evento: qué evento es, en qué estado está y sus secciones.
     Recibe $evento y $pestana: datos, panel, inscripciones, agenda, comites o entrada. --}}
<nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
    <a href="{{ route('eventos.index') }}">Eventos</a> / <span aria-current="page">{{ $evento->nombre_evento }}</span>
</nav>
<div class="mb-4 flex flex-wrap items-center gap-4">
    @if ($evento->logo_path)
        <x-ui.org-logo :path="$evento->logo_path" :nombre="$evento->nombre_evento" :size="64" />
    @endif
    <h1 class="min-w-0 break-words text-2xl font-bold">{{ $evento->nombre_evento }}</h1>
    <x-ui.badge :tono="$evento->estado->tono()">{{ $evento->estado->nombre_estado_evento }}</x-ui.badge>
</div>
<nav class="tabs" aria-label="Secciones del evento">
    <a href="{{ route('eventos.show', $evento) }}" class="tab" @if ($pestana === 'datos') aria-current="page" @endif>Datos</a>
    @can('ver-panel')
        <a href="{{ route('eventos.dashboard', $evento) }}" class="tab" @if ($pestana === 'panel') aria-current="page" @endif>Panel</a>
    @endcan
    @can('viewAny', App\Models\Inscripcion::class)
        <a href="{{ route('eventos.inscripciones.index', $evento) }}" class="tab" @if ($pestana === 'inscripciones') aria-current="page" @endif>Inscripciones</a>
    @endcan
    @can('viewAny', App\Models\ActividadEvento::class)
        <a href="{{ route('eventos.actividades.index', $evento) }}" class="tab" @if ($pestana === 'agenda') aria-current="page" @endif>Agenda</a>
    @endcan
    @can('viewAny', App\Models\ComiteEvento::class)
        <a href="{{ route('eventos.comites.index', $evento) }}" class="tab" @if ($pestana === 'comites') aria-current="page" @endif>Comités</a>
    @endcan
    {{-- La puerta de este evento, sin pasar por la lista. Solo mientras admite entradas (Abierto o Cerrado). --}}
    @if ($evento->admiteRegistroDeEntrada())
        @can('create', App\Models\AsistenciaEvento::class)
            <a href="{{ route('registro-entrada.show', $evento) }}" class="tab" @if ($pestana === 'entrada') aria-current="page" @endif>Registrar entrada</a>
        @endcan
    @endif
</nav>
