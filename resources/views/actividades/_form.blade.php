{{-- Campos de la actividad, compartidos por create y edit. Molde F1. --}}
@php
    $paraCampo = fn (string $campo) => str_replace(' ', 'T', (string) old($campo, $actividad->{$campo}?->format('Y-m-d H:i')));
@endphp

<p class="help mb-4">El evento va del {{ $evento->fecha_inicio->format('d/m/Y H:i') }} al {{ $evento->fecha_fin->format('d/m/Y H:i') }}.</p>

<div class="field-grid">
    <x-ui.field name="titulo" label="Título" required class="field-wide">
        <input id="titulo" name="titulo" type="text" class="input" maxlength="150" required value="{{ old('titulo', $actividad->titulo) }}"
               @error('titulo') aria-invalid="true" aria-describedby="titulo-error" @enderror>
    </x-ui.field>

    <x-ui.field name="expositor" label="Expositor">
        <input id="expositor" name="expositor" type="text" class="input" maxlength="150" value="{{ old('expositor', $actividad->expositor) }}"
               @error('expositor') aria-invalid="true" aria-describedby="expositor-error" @enderror>
    </x-ui.field>

    <x-ui.field name="lugar" label="Lugar" help="Dentro del evento: un salón, una cancha.">
        <input id="lugar" name="lugar" type="text" class="input" maxlength="100" value="{{ old('lugar', $actividad->lugar) }}"
               aria-describedby="lugar-ayuda @error('lugar') lugar-error @enderror"
               @error('lugar') aria-invalid="true" @enderror>
    </x-ui.field>

    <x-ui.field name="fecha_hora_inicio" label="Inicio" required class="field-row">
        <input id="fecha_hora_inicio" name="fecha_hora_inicio" type="datetime-local" class="input" required value="{{ $paraCampo('fecha_hora_inicio') }}"
               @error('fecha_hora_inicio') aria-invalid="true" aria-describedby="fecha_hora_inicio-error" @enderror>
    </x-ui.field>

    <x-ui.field name="fecha_hora_fin" label="Fin" required>
        <input id="fecha_hora_fin" name="fecha_hora_fin" type="datetime-local" class="input" required value="{{ $paraCampo('fecha_hora_fin') }}"
               @error('fecha_hora_fin') aria-invalid="true" aria-describedby="fecha_hora_fin-error" @enderror>
    </x-ui.field>
</div>
