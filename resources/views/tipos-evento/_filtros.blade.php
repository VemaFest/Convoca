{{-- Filtros del listado y de la papelera. Recibe $region (id de la región), $limpiar (URL de «Limpiar») y $fecha («Creado» o «Eliminado»). --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100"
               placeholder="Nombre del tipo de evento">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="desde" class="label">{{ $fecha }} desde</label>
        <input id="desde" type="date" name="desde" value="{{ request('desde') }}" class="input">
    </div>
    <div class="filter-item">
        <label for="hasta" class="label">{{ $fecha }} hasta</label>
        <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="input">
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\TipoEvento\IndexTipoEventoRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
