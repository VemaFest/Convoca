{{-- Filtros de los pagos de una inscripción. Recibe $region, $limpiar (URL de «Limpiar») y $metodos. --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="80" placeholder="Referencia">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="metodo" class="label">Método</label>
        <select id="metodo" name="metodo" class="select">
            <option value="">Todos</option>
            @foreach ($metodos as $id => $nombre)
                <option value="{{ $id }}" @selected(request('metodo') === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-item">
        <label for="desde" class="label">Desde</label>
        <input id="desde" type="date" name="desde" value="{{ request('desde') }}" class="input">
    </div>
    <div class="filter-item">
        <label for="hasta" class="label">Hasta</label>
        <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="input">
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Pago\IndexPagoRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
