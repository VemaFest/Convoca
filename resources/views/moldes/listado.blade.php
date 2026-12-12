{{--
    MOLDE L1 · Listado estándar (docs/diseno.md §4.1).
    Se copia a resources/views/<entidad>/index.blade.php y se reemplaza «eventos»,
    «evento» y las columnas. El orden y los atributos data-* son el contrato de
    isc305: no se renombran, mueven ni envuelven.
--}}
@extends('layouts.app')

@section('titulo', 'Eventos')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Eventos</h1>
        <a href="{{ route('moldes.formulario') }}" class="btn btn-primary">Nuevo evento</a>
    </div>

    <form data-list-form data-region="lista-eventos" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input"
                   placeholder="Nombre del evento">
        </div>
        <div class="filter-item">
            <label for="id_estado_evento" class="label">Estado</label>
            <select id="id_estado_evento" name="id_estado_evento" class="select">
                <option value="">Todos</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->id_estado_evento }}" @selected((string) request('id_estado_evento') === (string) $estado->id_estado_evento)>
                        {{ $estado->nombre_estado_evento }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach ([10, 15, 25, 50] as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Aplicar</button>
        <a href="{{ route('moldes.listado') }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de la skill: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-eventos" class="card overflow-hidden">
        @include('moldes._tabla')
    </div>
@endsection
