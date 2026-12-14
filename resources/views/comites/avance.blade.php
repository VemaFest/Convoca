@extends('layouts.app')

@section('titulo', 'Avance de los comités de '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <a href="{{ route('eventos.comites.index', $evento) }}">Comités</a> / <span aria-current="page">Avance</span>
    </nav>
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Avance de los comités</h1>
        <p class="mt-1 text-meta text-ink-muted">Pendientes incluye las tareas en proceso. El total cuenta también las canceladas.</p>
    </div>

    <form data-list-form data-region="lista-avance" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre del comité">
        </div>
        <x-ui.mas-filtros />
        <div class="filter-item">
            <label for="vencidas" class="label">Vencimiento</label>
            <select id="vencidas" name="vencidas" class="select">
                <option value="">Todos</option>
                <option value="1" @selected(request()->boolean('vencidas'))>Con tareas vencidas</option>
            </select>
        </div>
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach (App\Http\Requests\Comite\IndexAvanceRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Aplicar</button>
        <a href="{{ route('eventos.comites.avance', $evento) }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-avance" class="card overflow-hidden">
        @include('comites._tabla_avance')
    </div>
@endsection
