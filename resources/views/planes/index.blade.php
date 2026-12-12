@extends('layouts.app')

@section('titulo', 'Planes')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Planes</h1>
        @can('create', App\Models\Plan::class)
            <a href="{{ route('planes.create') }}" class="btn btn-primary">Nuevo plan</a>
        @endcan
    </div>

    <form data-list-form data-region="lista-planes" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100"
                   placeholder="Nombre del plan">
        </div>
        <div class="filter-item">
            <label for="incluye_gafetes" class="label">Gafetes</label>
            <select id="incluye_gafetes" name="incluye_gafetes" class="select">
                <option value="">Todos</option>
                <option value="1" @selected(request('incluye_gafetes') === '1')>Incluye</option>
                <option value="0" @selected(request('incluye_gafetes') === '0')>No incluye</option>
            </select>
        </div>
        <div class="filter-item">
            <label for="incluye_informes" class="label">Informes</label>
            <select id="incluye_informes" name="incluye_informes" class="select">
                <option value="">Todos</option>
                <option value="1" @selected(request('incluye_informes') === '1')>Incluye</option>
                <option value="0" @selected(request('incluye_informes') === '0')>No incluye</option>
            </select>
        </div>
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach (App\Http\Requests\Plan\IndexPlanRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Aplicar</button>
        <a href="{{ route('planes.index') }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-planes" class="card overflow-hidden">
        @include('planes._tabla')
    </div>
@endsection
