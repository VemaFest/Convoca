{{-- Filtros de los comités. Recibe $region, $limpiar y $papelera (bool): el rango mide la creación, y en la papelera la eliminación. --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre o descripción">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="desde" class="label">{{ $papelera ? 'Eliminado desde' : 'Creado desde' }}</label>
        <input id="desde" type="date" name="desde" value="{{ request('desde') }}" class="input">
    </div>
    <div class="filter-item">
        <label for="hasta" class="label">{{ $papelera ? 'Eliminado hasta' : 'Creado hasta' }}</label>
        <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="input">
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Comite\IndexComiteRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
