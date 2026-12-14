<form data-list-form data-region="lista-asistencia" method="get" class="list-filters">
    <div class="filter-search">
        <label for="q" class="label">Buscar</label>
        <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre, identidad o correo">
    </div>
    <x-ui.mas-filtros />
    <div class="filter-item">
        <label for="asistencia" class="label">Asistencia</label>
        <select id="asistencia" name="asistencia" class="select">
            <option value="">Todas</option>
            @foreach (App\Http\Requests\Asistencia\IndexAsistenciaRequest::ASISTENCIAS as $opcion)
                <option value="{{ $opcion }}" @selected(request('asistencia') === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <div class="filter-item-sm">
        <label for="per_page" class="label">Por página</label>
        <select id="per_page" name="per_page" class="select">
            @foreach (App\Http\Requests\IndexRequest::POR_PAGINA as $opcion)
                <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-secondary">Aplicar</button>
    <a href="{{ $limpiar }}" class="btn btn-secondary">Limpiar</a>
</form>

{{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
<p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>
