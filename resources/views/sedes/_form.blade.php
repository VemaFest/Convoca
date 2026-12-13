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

    <x-ui.field name="latitud" label="Latitud" help="Opcional. Entre -90 y 90, con punto decimal. Va junto con la longitud.">
        <input id="latitud" name="latitud" type="text" class="input"
               value="{{ old('latitud', $sede->latitud) }}"
               aria-describedby="latitud-ayuda @error('latitud') latitud-error @enderror"
               @error('latitud') aria-invalid="true" @enderror>
    </x-ui.field>

    <x-ui.field name="longitud" label="Longitud" help="Entre -180 y 180. En Honduras es negativa.">
        <input id="longitud" name="longitud" type="text" class="input"
               value="{{ old('longitud', $sede->longitud) }}"
               aria-describedby="longitud-ayuda @error('longitud') longitud-error @enderror"
               @error('longitud') aria-invalid="true" @enderror>
    </x-ui.field>
</div>
