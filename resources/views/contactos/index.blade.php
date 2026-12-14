@extends('layouts.app')

@section('titulo', 'Contactos de '.$participante->nombreCompleto())

@section('contenido')
    @include('participantes._encabezado', ['participante' => $participante, 'pestana' => 'contactos'])
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h2 class="text-xl font-bold">Contactos de emergencia</h2>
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
