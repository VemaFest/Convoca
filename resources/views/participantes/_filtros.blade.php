{{-- Filtros del listado y de la papelera. Recibe $region, $limpiar, $sexos y $papelera (bool): el listado filtra por fecha de registro; la papelera, por la de eliminación. --}}
<form data-list-form data-region="{{ $region }}" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre, identidad o correo">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="sexo" class="label">Sexo</label>
        <select id="sexo" name="sexo" class="select">
            <option value="">Todos</option>
            @foreach ($sexos as $id => $nombre)
                <option value="{{ $id }}" @selected(request('sexo') === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-item">
        <label for="desde" class="label">{{ $papelera ? 'Eliminado desde' : 'Registrado desde' }}</label>
        <input id="desde" type="date" name="desde" value="{{ request('desde') }}" class="input">
    </div>
    <div class="filter-item">
        <label for="hasta" class="label">{{ $papelera ? 'Eliminado hasta' : 'Registrado hasta' }}</label>
        <input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}" class="input">
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\Participante\IndexParticipanteRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>
