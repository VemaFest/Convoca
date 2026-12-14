{{-- Filtros del listado. Recibe $region (id de la región), $limpiar (URL de «Limpiar») y $roles. --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100"
               placeholder="Nombre o usuario">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="rol" class="label">Rol</label>
        <select id="rol" name="rol" class="select">
            <option value="">Todos</option>
            @foreach ($roles as $rol)
                <option value="{{ $rol->value }}" @selected(request('rol') === $rol->value)>{{ $rol->value }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Usuario\IndexUsuarioRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
