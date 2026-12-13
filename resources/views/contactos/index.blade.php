@extends('layouts.app')

@section('titulo', 'Contactos de '.$participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('participantes.index') }}">Participantes</a> / <a href="{{ route('participantes.show', $participante) }}">{{ $participante->nombreCompleto() }}</a> / <span aria-current="page">Contactos de emergencia</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Contactos de emergencia</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('viewTrash', App\Models\ContactoEmergencia::class)
                <a href="{{ route('participantes.contactos.papelera', $participante) }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('create', App\Models\ContactoEmergencia::class)
                <a href="{{ route('participantes.contactos.create', $participante) }}" class="btn btn-primary" data-dialogo>Nuevo contacto</a>
            @endcan
        </div>
    </div>

    @include('contactos._filtros', ['region' => 'lista-contactos', 'limpiar' => route('participantes.contactos.index', $participante), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-contactos" class="card overflow-hidden">
        @include('contactos._tabla')
    </div>
@endsection
