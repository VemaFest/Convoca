@extends('layouts.app')

@section('titulo', 'Registro de entrada')

@section('contenido')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Registro de entrada</h1>
        <p class="mt-1 text-meta text-ink-muted">Elegí el evento. Solo aparecen los Abiertos y los Cerrados.</p>
    </div>

    <form data-list-form data-region="lista-registro" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre del evento">
        </div>
        <x-ui.mas-filtros />
        <div class="filter-item">
            <label for="estado" class="label">Estado</label>
            <select id="estado" name="estado" class="select">
                <option value="">Todos</option>
                <option value="{{ App\Models\EstadoEvento::ABIERTO }}" @selected(request('estado') === (string) App\Models\EstadoEvento::ABIERTO)>Abierto</option>
                <option value="{{ App\Models\EstadoEvento::CERRADO }}" @selected(request('estado') === (string) App\Models\EstadoEvento::CERRADO)>Cerrado</option>
            </select>
        </div>
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach (App\Http\Requests\IndexRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Aplicar</button>
        <a href="{{ route('registro-entrada.index') }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-registro" class="card overflow-hidden">
        @include('registro-entrada._tabla')
    </div>
@endsection
