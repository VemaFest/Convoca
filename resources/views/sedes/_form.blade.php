{{-- Campos de la sede, compartidos por create y edit. Molde F1. --}}
<div class="field-grid">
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
                help="En Google Maps, hacé clic derecho sobre el lugar y copiá las coordenadas que aparecen arriba del menú. Los enlaces cortos del botón Compartir no sirven.">
        <input id="coordenadas_pegadas" name="coordenadas_pegadas" type="text" class="input" maxlength="4000" autocomplete="off" spellcheck="false" data-coordenadas-pegadas
               value="{{ old('coordenadas_pegadas') }}"
               aria-describedby="coordenadas_pegadas-ayuda @error('coordenadas_pegadas') coordenadas_pegadas-error @enderror"
               @error('coordenadas_pegadas') aria-invalid="true" @enderror>
    </x-ui.field>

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

    {{-- Solo con JavaScript (resources/js/selector-mapa.js): sin él quedan los campos de arriba. --}}
    <div class="field-wide noscript:hidden" data-mapa-zona>
        <button type="button" class="btn btn-secondary" data-mapa-abrir aria-expanded="false">Elegir en el mapa</button>
        <div class="mt-3" data-mapa-panel hidden>
            <p class="mb-2 text-meta text-ink-muted">Tocá el lugar para marcarlo. Con teclado, mové el mapa con las flechas y apretá Enter para marcar el centro.</p>
            <div class="isolate h-80 w-full rounded-control border border-border" data-mapa-lienzo></div>
        </div>
        <p class="mt-2 text-meta text-danger-fg" role="alert" data-mapa-aviso></p>
    </div>
</div>
