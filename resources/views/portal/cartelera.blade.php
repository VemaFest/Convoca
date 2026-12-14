@extends('layouts.portal')

@section('titulo', 'Eventos')

@section('ancho', 'max-w-5xl')

@section('contenido')
    <div>
        <h1 class="text-3xl font-bold">Eventos con inscripciones abiertas</h1>
        <p class="mt-1 text-base text-ink-muted">Elegí un evento e inscribite en línea.</p>

        <form data-list-form data-region="lista-cartelera" method="get" class="list-filters mt-6">
            <div class="filter-search">
                <label for="q" class="label">Buscar</label>
                <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100"
                       placeholder="Nombre del evento">
            </div>
            <x-ui.mas-filtros />
            <div class="filter-item">
                <label for="tipo" class="label">Tipo de evento</label>
                <select id="tipo" name="tipo" class="select">
                    <option value="">Todos</option>
                    @foreach ($tipos as $tipo)
                        <option value="{{ $tipo->id_tipo_evento }}" @selected(request('tipo') === (string) $tipo->id_tipo_evento)>{{ $tipo->nombre_tipo_evento }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-item-sm">
                <label for="per_page" class="label">Por página</label>
                <select id="per_page" name="per_page" class="select">
                    @foreach (App\Http\Requests\Portal\IndexCarteleraRequest::POR_PAGINA as $opcion)
                        <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Aplicar</button>
            <a href="{{ route('portal.cartelera', $organizacion->slug) }}" class="btn btn-secondary">Limpiar</a>
        </form>

        {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
        <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

        <div data-list-region id="lista-cartelera" class="card overflow-hidden">
            @include('portal._eventos')
        </div>
    </div>
@endsection
