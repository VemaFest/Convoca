{{-- Encabezado del detalle de un plan (molde D1): migas, h1 con acciones y pestañas. Recibe $plan y $pestana ('datos' o 'tarifas'). --}}
<nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
    <a href="{{ route('planes.index') }}">Planes</a> / <span aria-current="page">{{ $plan->nombre_plan }}</span>
</nav>

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <h1 class="text-2xl font-bold">{{ $plan->nombre_plan }}</h1>
    <div class="flex flex-wrap items-center gap-3">
        @can('delete', $plan)
            <a href="{{ route('planes.eliminar', $plan) }}" class="btn btn-secondary" data-dialogo>Eliminar</a>
        @endcan
        @can('update', $plan)
            <a href="{{ route('planes.edit', $plan) }}" class="btn btn-secondary">Editar</a>
        @endcan
    </div>
</div>

<nav aria-label="Secciones del plan" class="tabs">
    <a href="{{ route('planes.show', $plan) }}" class="tab" @if ($pestana === 'datos') aria-current="page" @endif>Datos</a>
    <a href="{{ route('planes.tarifas.index', $plan) }}" class="tab" @if ($pestana === 'tarifas') aria-current="page" @endif>Tarifas</a>
</nav>
