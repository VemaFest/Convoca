@extends('layouts.app')

@section('titulo', 'Inscribir en '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <span aria-current="page">Inscribir</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Inscribir participante</h1>
            <p class="mt-1 text-meta text-ink-muted">Elegí a quién. No aparecen quienes ya tienen inscripción en este evento, aunque esté cancelada o en la papelera: esa se reactiva o se restaura.</p>
        </div>
        @can('create', App\Models\Participante::class)
            {{-- Al guardar vuelve acá, a confirmar la inscripción de esa persona. --}}
            <a href="{{ route('participantes.create', ['inscribir_en' => $evento->getKey()]) }}" class="btn btn-secondary" data-dialogo>Registrar a alguien nuevo</a>
        @endcan
    </div>

    @include('participantes._filtros', ['region' => 'lista-candidatos', 'limpiar' => route('eventos.inscripciones.create', $evento), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-candidatos" class="card overflow-hidden">
        @include('inscripciones._candidatos')
    </div>
@endsection
