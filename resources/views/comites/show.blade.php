@extends('layouts.app')

@section('titulo', $comite->nombre_comite)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <a href="{{ route('eventos.comites.index', $evento) }}">Comités</a> / <span aria-current="page">Detalle</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">{{ $comite->nombre_comite }}</h1>
        @can('update', $comite)
            @unless ($evento->esSoloLectura())
                <a href="{{ route('comites.edit', $comite) }}" class="btn btn-secondary" data-dialogo>Editar</a>
            @endunless
        @endcan
    </div>

    <section class="card card-body w-full max-w-form" aria-labelledby="datos-comite">
        <h2 id="datos-comite" class="section-title">Datos del comité</h2>

        <dl class="field-grid">
            <div class="field-wide">
                <dt class="label">Descripción</dt>
                <dd class="{{ $comite->descripcion === null ? 'cell-empty' : '' }}">{{ $comite->descripcion ?? 'Sin descripción' }}</dd>
            </div>
        </dl>
    </section>
@endsection
