{{-- Filtros de las tareas. Recibe $region y $limpiar. --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Título o descripción">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="estado" class="label">Estado</label>
        <select id="estado" name="estado" class="select">
            <option value="">Todos</option>
            @foreach (Database\Seeders\CatalogosSeeder::CATALOGOS[App\Models\EstadoTarea::class] as $id => $nombre)
                <option value="{{ $id }}" @selected((string) request('estado') === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-item">
        <label for="vencidas" class="label">Vencimiento</label>
        <select id="vencidas" name="vencidas" class="select">
            <option value="">Todas</option>
            <option value="1" @selected(request()->boolean('vencidas'))>Solo vencidas</option>
        </select>
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Tarea\IndexTareaRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
