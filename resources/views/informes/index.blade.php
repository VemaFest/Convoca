@extends('layouts.app')

@section('titulo', $informe->titulo())

@section('contenido')
    <h1 class="mb-4 text-2xl font-bold">{{ $informe->titulo() }}</h1>

    <nav class="tabs" aria-label="Informes">
        @foreach (App\Services\Informes\Informes::PESTANAS as $otra => $nombre)
            @can(app(App\Services\Informes\Informes::CLASES[$otra])->permiso())
                <a href="{{ route('informes.'.$otra) }}" class="tab" @if ($otra === $clave) aria-current="page" @endif>{{ $nombre }}</a>
            @endcan
        @endforeach
    </nav>

    <form data-list-form data-region="lista-informe" method="get" action="{{ route('informes.'.$clave) }}" class="list-filters">
        @foreach ($campos as $nombre => $campo)
            <div class="{{ $campo['tipo'] === 'busqueda' ? 'filter-search' : 'filter-item' }}">
                <label for="{{ $nombre }}" class="label">{{ $campo['etiqueta'] }}</label>
                @if ($campo['tipo'] === 'lista')
                    <select id="{{ $nombre }}" name="{{ $nombre }}" class="select">
                        <option value="">{{ $campo['vacio'] }}</option>
                        @foreach ($campo['opciones'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected((string) request($nombre) === (string) $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                @else
                    <input id="{{ $nombre }}" name="{{ $nombre }}" value="{{ request($nombre) }}" class="input" type="{{ $campo['tipo'] === 'fecha' ? 'date' : 'search' }}" @if ($campo['tipo'] === 'busqueda') maxlength="100" @endif>
                @endif
            </div>
        @endforeach
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach (App\Http\Requests\IndexRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Aplicar</button>
        <a href="{{ route('informes.'.$clave) }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-informe" class="card overflow-hidden">
        @include('informes._tabla')
    </div>
@endsection
