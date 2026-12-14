{{-- Campos de la sede, compartidos por create y edit. Molde F1. --}}
<div class="field-grid">
    {{-- Solo con JavaScript (resources/js/selector-mapa.js): sin él quedan los campos de abajo. Va primero: elegir un
         lugar llena el nombre, la dirección y el punto. --}}
    <div class="field-wide noscript:hidden" data-mapa-zona>
        {{-- Sin `name`: no se envía con la sede. --}}
        <label for="buscar_lugar" class="label">Buscá el lugar por su nombre</label>
        <div class="flex flex-wrap gap-2">
            <input id="buscar_lugar" type="search" class="input flex-1" maxlength="200" autocomplete="off"
                   placeholder="Parque central de Choluteca" data-mapa-busqueda>
            <button type="button" class="btn btn-secondary" data-mapa-buscar>Buscar</button>
        </div>
        <p class="help" role="status" data-mapa-estado></p>
        <ul class="mt-2 flex flex-col gap-1" data-mapa-resultados></ul>
        <p class="help">
            ¿No aparece? <a href="https://www.google.com/maps/search/?api=1&amp;query=Honduras" target="_blank" rel="noopener noreferrer" data-mapa-google>Buscalo en Google Maps</a>,
            copiá el enlace de la barra de direcciones y pegalo más abajo: el punto, el nombre y la dirección se llenan solos.
        </p>
        <button type="button" class="btn btn-secondary mt-3" data-mapa-abrir aria-expanded="false">Elegir en el mapa</button>
        <div class="mt-3" data-mapa-panel hidden>
            <div class="isolate h-80 w-full rounded-control border border-border" data-mapa-lienzo></div>
            <p class="help">Tocá el punto para marcarlo. Con teclado, mové el mapa con las flechas y apretá Enter para marcar el centro.</p>
        </div>
        <p class="mt-2 text-meta text-danger-fg" role="alert" data-mapa-aviso></p>
    </div>

    <x-ui.field name="nombre_sede" label="Nombre" required help="Único dentro de tu organización." class="field-wide">
        <input id="nombre_sede" name="nombre_sede" type="text" class="input" maxlength="150" required
               value="{{ old('nombre_sede', $sede->nombre_sede) }}"
               aria-describedby="nombre_sede-ayuda @error('nombre_sede') nombre_sede-error @enderror"
               @error('nombre_sede') aria-invalid="true" @enderror>
    </x-ui.field>

    <x-ui.field name="direccion" label="Dirección" class="field-wide">
        <input id="direccion" name="direccion" type="text" class="input" maxlength="255"
               value="{{ old('direccion', $sede->direccion) }}"
               @error('direccion') aria-invalid="true" aria-describedby="direccion-error" @enderror>
    </x-ui.field>

    <x-ui.field name="coordenadas_pegadas" label="Pegá las coordenadas o el enlace de Google Maps" class="field-wide"
                help="De Google Maps, pegá el enlace de la barra de direcciones (trae el nombre) o las coordenadas. Los enlaces cortos del botón Compartir no sirven.">
        <input id="coordenadas_pegadas" name="coordenadas_pegadas" type="text" class="input" maxlength="4000" autocomplete="off" spellcheck="false" data-coordenadas-pegadas
               value="{{ old('coordenadas_pegadas') }}"
               aria-describedby="coordenadas_pegadas-ayuda @error('coordenadas_pegadas') coordenadas_pegadas-error @enderror"
               @error('coordenadas_pegadas') aria-invalid="true" @enderror>
    </x-ui.field>

    {{-- Plegadas: casi siempre las llena el mapa o el enlace pegado. Abiertas si ya hay un valor o un error. --}}
    <details class="field-wide" {{ filled(old('latitud', $sede->latitud)) || filled(old('longitud', $sede->longitud)) || $errors->has('latitud') || $errors->has('longitud') ? 'open' : '' }}>
        <summary class="flex min-h-control cursor-pointer items-center text-sm font-semibold text-accent">Latitud y longitud</summary>
        <div class="field-grid mt-2">
    <x-ui.field name="latitud" label="Latitud" help="Opcional. Entre -90 y 90, con punto decimal. Va junto con la longitud.">
        <input id="latitud" name="latitud" type="text" class="input" data-coordenada="latitud" data-guardado="{{ $sede->latitud }}"
               value="{{ old('latitud', $sede->latitud) }}"
               aria-describedby="latitud-ayuda @error('latitud') latitud-error @enderror"
               @error('latitud') aria-invalid="true" @enderror>
    </x-ui.field>

    <x-ui.field name="longitud" label="Longitud" help="Entre -180 y 180. En Honduras es negativa.">
        <input id="longitud" name="longitud" type="text" class="input" data-coordenada="longitud" data-guardado="{{ $sede->longitud }}"
               value="{{ old('longitud', $sede->longitud) }}"
               aria-describedby="longitud-ayuda @error('longitud') longitud-error @enderror"
               @error('longitud') aria-invalid="true" @enderror>
    </x-ui.field>
        </div>
    </details>
</div>
