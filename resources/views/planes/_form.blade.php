{{-- Una casilla sin marcar no envía nada: si hay datos escritos, manda lo escrito y no lo guardado. --}}
{{-- Campos del plan, compartidos por create y edit. Molde F1: nombre; límites en pareja; lo que incluye. --}}
<div class="field-grid">
    <x-ui.field name="nombre_plan" label="Nombre" class="field-wide" required>
        <input id="nombre_plan" name="nombre_plan" type="text" class="input" maxlength="60" required
               value="{{ old('nombre_plan', $plan->nombre_plan) }}"
               @error('nombre_plan') aria-invalid="true" aria-describedby="nombre_plan-error" @enderror>
    </x-ui.field>

    <x-ui.field name="max_eventos" label="Máximo de eventos" help="Vacío = sin límite." class="field-row">
        <input id="max_eventos" name="max_eventos" type="number" min="1" step="1" inputmode="numeric" class="input"
               value="{{ old('max_eventos', $plan->max_eventos) }}"
               aria-describedby="max_eventos-ayuda @error('max_eventos') max_eventos-error @enderror"
               @error('max_eventos') aria-invalid="true" @enderror>
    </x-ui.field>

    <x-ui.field name="max_participantes" label="Máximo de participantes" help="Vacío = sin límite.">
        <input id="max_participantes" name="max_participantes" type="number" min="1" step="1" inputmode="numeric" class="input"
               value="{{ old('max_participantes', $plan->max_participantes) }}"
               aria-describedby="max_participantes-ayuda @error('max_participantes') max_participantes-error @enderror"
               @error('max_participantes') aria-invalid="true" @enderror>
    </x-ui.field>

    <p class="help field-wide -mt-2">Los límites cuentan todo lo que la organización tenga fuera de la papelera.</p>

    <fieldset class="field-wide">
        <legend class="label">Incluye</legend>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="opcion" for="incluye_gafetes">
                <input id="incluye_gafetes" type="checkbox" name="incluye_gafetes" value="1" class="checkbox mt-0.5"
                       @checked(session()->hasOldInput() ? old('incluye_gafetes') : $plan->incluye_gafetes)>
                <span><span class="block font-semibold">Gafetes con código QR</span><span class="text-meta text-ink-muted">Imprimir y enviar el gafete de cada inscrito.</span></span>
            </label>
            <label class="opcion" for="incluye_informes">
                <input id="incluye_informes" type="checkbox" name="incluye_informes" value="1" class="checkbox mt-0.5"
                       @checked(session()->hasOldInput() ? old('incluye_informes') : $plan->incluye_informes)>
                <span><span class="block font-semibold">Informes y exportaciones</span><span class="text-meta text-ink-muted">Informes de inscripciones, pagos y asistencia.</span></span>
            </label>
        </div>
    </fieldset>
</div>
