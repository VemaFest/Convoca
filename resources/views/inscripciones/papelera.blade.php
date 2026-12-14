@extends('layouts.app')

@section('titulo', 'Papelera de inscripciones')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Papelera de inscripciones de {{ $evento->nombre_evento }}</h1>
        <a href="{{ route('eventos.inscripciones.index', $evento) }}" class="btn btn-secondary">Volver a las inscripciones</a>
    </div>

    <form data-list-form data-region="lista-inscripciones-papelera" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre, identidad o correo">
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
                @foreach (App\Http\Requests\Inscripcion\IndexInscripcionRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Aplicar</button>
        <a href="{{ route('eventos.inscripciones.papelera', $evento) }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-inscripciones-papelera" class="card overflow-hidden">
        @include('inscripciones._tabla_papelera')
    </div>
@endsection
