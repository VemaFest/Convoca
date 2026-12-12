{{-- Campo del tipo de evento, compartido por create y edit. Molde F2. --}}
<div class="grid gap-4">
    <x-ui.field name="nombre_tipo_evento" label="Nombre" required help="Único dentro de tu organización. Por ejemplo: Retiro, Capacitación, Convención.">
        <input id="nombre_tipo_evento" name="nombre_tipo_evento" type="text" class="input" maxlength="80" required
               value="{{ old('nombre_tipo_evento', $tipo->nombre_tipo_evento) }}"
               aria-describedby="nombre_tipo_evento-ayuda @error('nombre_tipo_evento') nombre_tipo_evento-error @enderror"
               @error('nombre_tipo_evento') aria-invalid="true" @enderror>
    </x-ui.field>
</div>
