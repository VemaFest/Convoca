{{-- Encabezado común de las pantallas de una persona. Recibe $participante y $pestana: datos, contactos o historial. --}}
<nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
    <a href="{{ route('participantes.index') }}">Participantes</a> / <span aria-current="page">{{ $participante->nombreCompleto() }}</span>
</nav>
<h1 class="mb-4 break-words text-2xl font-bold">{{ $participante->nombreCompleto() }}</h1>
<nav class="tabs" aria-label="Secciones del participante">
    <a href="{{ route('participantes.show', $participante) }}" class="tab" @if ($pestana === 'datos') aria-current="page" @endif>Datos</a>
    @can('viewAny', App\Models\ContactoEmergencia::class)
        <a href="{{ route('participantes.contactos.index', $participante) }}" class="tab" @if ($pestana === 'contactos') aria-current="page" @endif>Contactos de emergencia</a>
    @endcan
    @can('verHistorial', $participante)
        <a href="{{ route('participantes.historial', $participante) }}" class="tab" @if ($pestana === 'historial') aria-current="page" @endif>Historial de eventos</a>
    @endcan
</nav>
