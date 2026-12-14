@extends('layouts.app')

@section('titulo', $plan->nombre_plan)

@section('contenido')
    @include('planes._encabezado', ['plan' => $plan, 'pestana' => 'datos'])

    <div class="grid items-start gap-4 xl:grid-cols-2">
        <section class="card card-body max-w-form" aria-labelledby="datos-plan">
            <h2 id="datos-plan" class="section-title">Lo que permite</h2>
            <dl class="field-grid">
                <div><dt class="label">Máximo de eventos</dt><dd class="hora">{{ $plan->max_eventos ?? 'Sin límite' }}</dd></div>
                <div><dt class="label">Máximo de participantes</dt><dd class="hora">{{ $plan->max_participantes ?? 'Sin límite' }}</dd></div>
                <div><dt class="label">Gafetes con código QR</dt><dd class="cifra">{{ $plan->incluye_gafetes ? 'Incluye' : 'No incluye' }}</dd></div>
                <div><dt class="label">Informes y exportaciones</dt><dd class="cifra">{{ $plan->incluye_informes ? 'Incluye' : 'No incluye' }}</dd></div>
            </dl>
        </section>

        <div class="flex max-w-form flex-col gap-4">
            <section class="card card-body" aria-labelledby="precios">
                <h2 id="precios" class="section-title">Precios</h2>
                @forelse ($plan->tarifas->sortBy('id_modalidad') as $tarifa)
                    <dl class="dato"><dt>{{ $tarifa->modalidad->nombre_modalidad }}</dt><dd class="{{ $tarifa->precio === null ? 'cell-empty' : 'cifra' }}">{{ $tarifa->precioParaMostrar() ?? 'Por definir' }}</dd></dl>
                @empty
                    <p>Sin tarifas, este plan no se puede asignar a ninguna organización.</p>
                    <a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-primary mt-3">Ponerle precio</a>
                @endforelse
            </section>

            <section class="card card-body" aria-labelledby="quien">
                <h2 id="quien" class="section-title">Organizaciones que lo usan</h2>
                @forelse ($organizaciones->take(8) as $organizacion)
                    <div class="dato">
                        <a href="{{ route('organizaciones.edit', $organizacion) }}" class="inline-flex min-h-control min-w-0 items-center break-words" data-dialogo>{{ $organizacion->nombre_organizacion }}</a>
                        <x-ui.badge :tono="$organizacion->tonoEstado()">{{ $organizacion->estado() }}</x-ui.badge>
                    </div>
                @empty
                    <p class="cell-empty">Ninguna todavía. Se asigna al crear o editar una organización.</p>
                @endforelse
                @if ($organizaciones->count() > 8)
                    <p class="mt-3 text-meta text-ink-muted">Y {{ $organizaciones->count() - 8 }} más, en <a href="{{ route('organizaciones.index') }}">Organizaciones</a>.</p>
                @endif
            </section>
        </div>
    </div>

    @can('delete', $plan)
        <div class="zona-peligro mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
            <p class="text-ink-muted">
                {{ $organizaciones->isEmpty() ? 'Eliminarlo lo manda a la papelera y deja de poder asignarse.' : 'Mientras alguna organización lo use, no se puede eliminar.' }}
            </p>
            <a href="{{ route('planes.eliminar', $plan) }}" class="btn btn-secondary" data-dialogo>Eliminar plan</a>
        </div>
    @endcan
@endsection
