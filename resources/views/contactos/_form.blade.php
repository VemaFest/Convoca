{{-- Campos del contacto, compartidos por create y edit. Molde F1. --}}
<div class="field-grid">
    <x-ui.field name="nombre_contacto" label="Nombre" required class="field-wide">
        <input id="nombre_contacto" name="nombre_contacto" type="text" class="input" maxlength="150" required value="{{ old('nombre_contacto', $contacto->nombre_contacto) }}"
               @error('nombre_contacto') aria-invalid="true" aria-describedby="nombre_contacto-error" @enderror>
    </x-ui.field>

    <x-ui.field name="telefono" label="Teléfono" required>
        <input id="telefono" name="telefono" type="tel" class="input" maxlength="20" required value="{{ old('telefono', $contacto->telefono) }}"
               @error('telefono') aria-invalid="true" aria-describedby="telefono-error" @enderror>
    </x-ui.field>

    <x-ui.field name="parentesco" label="Parentesco" help="Por ejemplo: madre, cónyuge, vecino.">
        <input id="parentesco" name="parentesco" type="text" class="input" maxlength="50" value="{{ old('parentesco', $contacto->parentesco) }}"
               aria-describedby="parentesco-ayuda @error('parentesco') parentesco-error @enderror"
               @error('parentesco') aria-invalid="true" @enderror>
    </x-ui.field>
</div>
