{{-- Campos del participante, compartidos por create y edit. Molde F1. --}}
{{-- Ancla del resumen de errores para el límite del plan (RN-08), que no es de ningún campo. --}}
<div id="plan">
    @if ($errors->has('plan') || ($avisoDelPlan ?? null) !== null)
        <div class="alert alert-warning mb-4"><p>{{ $errors->first('plan') ?: $avisoDelPlan }}</p></div>
    @endif
</div>

{{-- Quien viene de «Inscribir» vuelve ahí después de guardar. --}}
@if (old('inscribir_en', request()->query('inscribir_en')))
    <input type="hidden" name="inscribir_en" value="{{ old('inscribir_en', request()->query('inscribir_en')) }}">
@endif

<div class="field-grid">
    <h2 class="section-title field-wide mb-0">Quién es</h2>

    <x-ui.field name="nombres" label="Nombres" required>
        <input id="nombres" name="nombres" type="text" class="input" maxlength="100" required value="{{ old('nombres', $participante->nombres) }}"
               @error('nombres') aria-invalid="true" aria-describedby="nombres-error" @enderror>
    </x-ui.field>

    <x-ui.field name="apellidos" label="Apellidos" required>
        <input id="apellidos" name="apellidos" type="text" class="input" maxlength="100" required value="{{ old('apellidos', $participante->apellidos) }}"
               @error('apellidos') aria-invalid="true" aria-describedby="apellidos-error" @enderror>
    </x-ui.field>

    <x-ui.field name="id_sexo" label="Sexo" required>
        <select id="id_sexo" name="id_sexo" class="select" required @error('id_sexo') aria-invalid="true" aria-describedby="id_sexo-error" @enderror>
            <option value="">Elegí una opción</option>
            @foreach ($sexos as $id => $nombre)
                <option value="{{ $id }}" @selected((string) old('id_sexo', $participante->id_sexo) === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </x-ui.field>

    <x-ui.field name="fecha_nacimiento" label="Fecha de nacimiento">
        <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" class="input" value="{{ old('fecha_nacimiento', $participante->fecha_nacimiento?->format('Y-m-d')) }}"
               @error('fecha_nacimiento') aria-invalid="true" aria-describedby="fecha_nacimiento-error" @enderror>
    </x-ui.field>

    <x-ui.field name="identidad" label="Identidad" help="Con la identidad o el correo, el portal reconoce a la persona y no la duplica.">
        <input id="identidad" name="identidad" type="text" class="input" maxlength="20" value="{{ old('identidad', $participante->identidad) }}"
               aria-describedby="identidad-ayuda @error('identidad') identidad-error @enderror"
               @error('identidad') aria-invalid="true" @enderror>
    </x-ui.field>

    <h2 class="section-title field-wide mb-0 mt-2">Cómo se la contacta</h2>

    <x-ui.field name="telefono" label="Teléfono" class="field-row">
        <input id="telefono" name="telefono" type="tel" class="input" maxlength="20" value="{{ old('telefono', $participante->telefono) }}"
               @error('telefono') aria-invalid="true" aria-describedby="telefono-error" @enderror>
    </x-ui.field>

    <x-ui.field name="correo_electronico" label="Correo electrónico">
        <input id="correo_electronico" name="correo_electronico" type="email" class="input" maxlength="100" value="{{ old('correo_electronico', $participante->correo_electronico) }}"
               @error('correo_electronico') aria-invalid="true" aria-describedby="correo_electronico-error" @enderror>
    </x-ui.field>
</div>
