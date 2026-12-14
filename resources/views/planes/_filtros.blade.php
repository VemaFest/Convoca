{{-- Filtros del listado y de la papelera. Recibe $region (id de la región) y $limpiar (URL de «Limpiar»). --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100"
               placeholder="Nombre del plan">
    </div>
    <div class="filter-item">
        <label for="incluye_gafetes" class="label">Gafetes</label>
        <select id="incluye_gafetes" name="incluye_gafetes" class="select">
            <option value="">Todos</option>
            <option value="1" @selected(request('incluye_gafetes') === '1')>Incluye</option>
            <option value="0" @selected(request('incluye_gafetes') === '0')>No incluye</option>
        </select>
    </div>
    <div class="filter-item">
        <label for="incluye_informes" class="label">Informes</label>
        <select id="incluye_informes" name="incluye_informes" class="select">
            <option value="">Todos</option>
            <option value="1" @selected(request('incluye_informes') === '1')>Incluye</option>
            <option value="0" @selected(request('incluye_informes') === '0')>No incluye</option>
        </select>
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Plan\IndexPlanRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
