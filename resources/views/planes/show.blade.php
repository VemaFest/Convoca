@extends('layouts.app')

@section('titulo', $plan->nombre_plan)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('planes.index') }}">Planes</a> / <span aria-current="page">{{ $plan->nombre_plan }}</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">{{ $plan->nombre_plan }}</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('delete', $plan)
                <a href="{{ route('planes.eliminar', $plan) }}" class="btn btn-secondary">Eliminar</a>
            @endcan
            @can('update', $plan)
                <a href="{{ route('planes.edit', $plan) }}" class="btn btn-secondary">Editar</a>
            @endcan
        </div>
    </div>

    <section class="card card-body max-w-form" aria-labelledby="datos-plan">
        <h2 id="datos-plan" class="section-title">Datos del plan</h2>

        <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="label">Máximo de eventos</dt>
                <dd class="{{ $plan->max_eventos === null ? 'cell-empty' : '' }}">{{ $plan->max_eventos ?? 'Sin límite' }}</dd>
            </div>
            <div>
                <dt class="label">Máximo de participantes</dt>
                <dd class="{{ $plan->max_participantes === null ? 'cell-empty' : '' }}">{{ $plan->max_participantes ?? 'Sin límite' }}</dd>
            </div>
            <div>
                <dt class="label">Gafetes con código QR</dt>
                <dd>{{ $plan->incluye_gafetes ? 'Incluye' : 'No incluye' }}</dd>
            </div>
            <div>
                <dt class="label">Informes y exportaciones</dt>
                <dd>{{ $plan->incluye_informes ? 'Incluye' : 'No incluye' }}</dd>
            </div>
        </dl>
    </section>
@endsection
