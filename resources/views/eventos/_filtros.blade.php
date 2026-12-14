{{-- Filtros del listado de eventos (RF-M1-13). Recibe $region (id de la región), $limpiar (URL de «Limpiar»), $estados, $tipos y $papelera (bool):
     el listado filtra por estado y por las fechas del evento; la papelera, por fecha de eliminación. --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre del evento">
    </div>
    <x-ui.mas-filtros />
    @unless ($papelera)
        <div class="filter-item">
            <label for="estado" class="label">Estado</label>
            <select id="estado" name="estado" class="select">
                <option value="">Todos</option>
                @foreach ($estados as $id => $nombre)
                    <option value="{{ $id }}" @selected(request('estado') === (string) $id)>{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
    @endunless
    <div class="filter-item">
        <label for="tipo" class="label">Tipo</label>
        <select id="tipo" name="tipo" class="select">
            <option value="">Todos</option>
            @foreach ($tipos as $id => $nombre)
                <option value="{{ $id }}" @selected(request('tipo') === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-item">
        <label for="desde" class="label">{{ $papelera ? 'Eliminado desde' : 'Fecha desde' }}</label>
        <input id="desde" type="date" name="desde" value="{{ request('desde') }}" class="input">
    </div>
    <div class="filter-item">
        <label for="hasta" class="label">{{ $papelera ? 'Eliminado hasta' : 'Fecha hasta' }}</label>
        <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="input">
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Evento\IndexEventoRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
