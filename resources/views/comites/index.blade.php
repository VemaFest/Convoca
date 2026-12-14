@extends('layouts.app')

@section('titulo', 'Comités de '.$evento->nombre_evento)

@section('contenido')
    @include('eventos._encabezado', ['evento' => $evento, 'pestana' => 'comites'])
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h2 class="text-xl font-bold">Comités</h2>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('eventos.comites.avance', $evento) }}" class="btn btn-secondary">Avance</a>
            @can('viewTrash', App\Models\ComiteEvento::class)
                <a href="{{ route('eventos.comites.papelera', $evento) }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('create', App\Models\ComiteEvento::class)
                @unless ($evento->esSoloLectura())
                    <a href="{{ route('eventos.comites.create', $evento) }}" class="btn btn-primary" data-dialogo>Nuevo comité</a>
                @endunless
            @endcan
        </div>
    </div>

    @include('comites._filtros', ['region' => 'lista-comites', 'limpiar' => route('eventos.comites.index', $evento), 'papelera' => false])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-comites" class="card overflow-hidden">
        @include('comites._tabla')
    </div>
@endsection
