@extends('layouts.app')

@section('titulo', $comite->nombre_comite)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <a href="{{ route('eventos.comites.index', $evento) }}">Comités</a> / <span aria-current="page">Detalle</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">{{ $comite->nombre_comite }}</h1>
        @can('update', $comite)
            @unless ($evento->esSoloLectura())
                <a href="{{ route('comites.edit', $comite) }}" class="btn btn-secondary" data-dialogo>Editar</a>
            @endunless
        @endcan
    </div>

    <p class="mb-6 {{ $comite->descripcion === null ? 'cell-empty' : 'text-ink-muted' }}">{{ $comite->descripcion ?? 'Sin descripción' }}</p>

    @include('comites._pestanas')

    <section aria-labelledby="equipo">
        <div class="mb-3 flex flex-wrap items-center justify-end gap-3">
            <h2 id="equipo" class="sr-only">Equipo</h2>
            <div class="flex flex-wrap items-center gap-3">
                @can('viewTrash', App\Models\ComiteMiembro::class)
                    <a href="{{ route('comites.miembros.papelera', $comite) }}" class="btn btn-secondary">Papelera</a>
                @endcan
                @can('create', App\Models\ComiteMiembro::class)
                    @unless ($evento->esSoloLectura())
                        <a href="{{ route('comites.miembros.create', $comite) }}" class="btn btn-primary">Sumar personas</a>
                    @endunless
                @endcan
            </div>
        </div>

        @include('miembros._filtros', ['region' => 'lista-miembros', 'limpiar' => route('comites.show', $comite)])

        {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
        <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

        <div data-list-region id="lista-miembros" class="card overflow-hidden">
            @include('miembros._tabla')
        </div>
    </section>
@endsection
