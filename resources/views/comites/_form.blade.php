{{-- Campos del comité, compartidos por create y edit. Molde F1. --}}
<div class="field-grid">
    <x-ui.field name="nombre_comite" label="Nombre" required class="field-wide">
        <input id="nombre_comite" name="nombre_comite" type="text" class="input" maxlength="100" required value="{{ old('nombre_comite', $comite->nombre_comite) }}"
               @error('nombre_comite') aria-invalid="true" aria-describedby="nombre_comite-error" @enderror>
    </x-ui.field>

    <x-ui.field name="descripcion" label="Descripción" help="De qué se encarga." class="field-wide">
        <input id="descripcion" name="descripcion" type="text" class="input" maxlength="255" value="{{ old('descripcion', $comite->descripcion) }}"
               aria-describedby="descripcion-ayuda @error('descripcion') descripcion-error @enderror"
               @error('descripcion') aria-invalid="true" @enderror>
    </x-ui.field>
</div>
