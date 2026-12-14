@extends('layouts.app')

@section('titulo', 'Historial de '.$participante->nombreCompleto())

@section('contenido')
    @include('participantes._encabezado', ['participante' => $participante, 'pestana' => 'historial'])
    <div class="mb-6">
        <h2 class="text-xl font-bold">Historial de eventos</h2>
    </div>

    <form data-list-form data-region="lista-historial" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre del evento">
        </div>
        <x-ui.mas-filtros />
        <div class="filter-item">
            <label for="estado" class="label">Estado</label>
            <select id="estado" name="estado" class="select">
                <option value="">Todos</option>
                @foreach ($estados as $id => $nombre)
                    <option value="{{ $id }}" @selected(request('estado') === (string) $id)>{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach (App\Http\Requests\Participante\IndexHistorialRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Aplicar</button>
        <a href="{{ route('participantes.historial', $participante) }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-historial" class="card overflow-hidden">
        @include('participantes.historial._tabla')
    </div>
@endsection
