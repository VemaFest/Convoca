{{-- Filtros del listado de tarifas. Recibe $region (id de la región) y $limpiar (URL de «Limpiar»). --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100"
               placeholder="Modalidad de cobro">
    </div>
    <div class="filter-item">
        <label for="con_precio" class="label">Precio</label>
        <select id="con_precio" name="con_precio" class="select">
            <option value="">Todos</option>
            <option value="1" @selected(request('con_precio') === '1')>Con precio</option>
            <option value="0" @selected(request('con_precio') === '0')>Por definir</option>
        </select>
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\PlanTarifa\IndexPlanTarifaRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
