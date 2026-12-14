{{-- Campos del plan, compartidos por create y edit. Molde F1. El nombre va solo en su fila; los dos límites son pareja; «Incluye» es otra idea y empieza fila nueva. --}}
<div class="field-grid">
    <x-ui.field name="nombre_plan" label="Nombre" required>
        <input id="nombre_plan" name="nombre_plan" type="text" class="input" maxlength="60" required
               value="{{ old('nombre_plan', $plan->nombre_plan) }}"
               @error('nombre_plan') aria-invalid="true" aria-describedby="nombre_plan-error" @enderror>
    </x-ui.field>

    <x-ui.field name="max_eventos" label="Máximo de eventos" help="Vacío = sin límite." class="field-row">
        <input id="max_eventos" name="max_eventos" type="number" min="1" step="1" class="input"
               value="{{ old('max_eventos', $plan->max_eventos) }}"
               aria-describedby="max_eventos-ayuda @error('max_eventos') max_eventos-error @enderror"
               @error('max_eventos') aria-invalid="true" @enderror>
    </x-ui.field>

    <x-ui.field name="max_participantes" label="Máximo de participantes" help="Vacío = sin límite.">
        <input id="max_participantes" name="max_participantes" type="number" min="1" step="1" class="input"
               value="{{ old('max_participantes', $plan->max_participantes) }}"
               aria-describedby="max_participantes-ayuda @error('max_participantes') max_participantes-error @enderror"
               @error('max_participantes') aria-invalid="true" @enderror>
    </x-ui.field>

    <fieldset class="field-row grid">
        <legend class="label">Incluye</legend>

        <div class="flex min-h-control items-center gap-3">
            <input id="incluye_gafetes" type="checkbox" name="incluye_gafetes" value="1" class="checkbox"
                   @checked(session()->hasOldInput() ? old('incluye_gafetes') : $plan->incluye_gafetes)>
            <label for="incluye_gafetes" class="text-sm">Gafetes con código QR</label>
        </div>

        <div class="flex min-h-control items-center gap-3">
            <input id="incluye_informes" type="checkbox" name="incluye_informes" value="1" class="checkbox"
                   @checked(session()->hasOldInput() ? old('incluye_informes') : $plan->incluye_informes)>
            <label for="incluye_informes" class="text-sm">Informes y exportaciones</label>
        </div>
    </fieldset>
</div>
