{{-- Filtros del listado. Recibe $region (id de la región), $limpiar (URL de «Limpiar») y $planes. --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100"
               placeholder="Nombre o slug">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="id_plan" class="label">Plan</label>
        <select id="id_plan" name="id_plan" class="select">
            <option value="">Todos</option>
            @foreach ($planes as $plan)
                <option value="{{ $plan->id_plan }}" @selected((string) request('id_plan') === (string) $plan->id_plan)>{{ $plan->nombre_plan }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-item">
        <label for="activa" class="label">Estado</label>
        <select id="activa" name="activa" class="select">
            <option value="">Todos</option>
            <option value="1" @selected(request('activa') === '1')>Activas</option>
            <option value="0" @selected(request('activa') === '0')>Inactivas</option>
        </select>
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Organizacion\IndexOrganizacionRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
