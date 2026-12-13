{{-- Campos de la organización, compartidos por create y edit. Molde F1. Parejas: nombre y slug (identidad), correo y teléfono (contacto), plan y vencimiento (suscripción).
     El logo, el estado y el primer administrador son otras ideas y empiezan fila nueva. --}}
<div class="field-grid">
    <x-ui.field name="nombre_organizacion" label="Nombre" required>
        <input id="nombre_organizacion" name="nombre_organizacion" type="text" class="input" maxlength="150" required
               value="{{ old('nombre_organizacion', $organizacion->nombre_organizacion) }}"
               @error('nombre_organizacion') aria-invalid="true" aria-describedby="nombre_organizacion-error" @enderror>
    </x-ui.field>

    @if ($organizacion->exists)
        {{-- El slug es la URL pública: no se cambia después de crear. Si pudiera cambiar, el viejo quedaría libre para otra organización. --}}
        <div>
            <span class="label">Slug</span>
            <p class="font-medium">{{ $organizacion->slug }}</p>
            <p class="help">Es la dirección pública de la organización y no se puede cambiar.</p>
        </div>
    @else
        <x-ui.field name="slug" label="Slug" required help="Es la dirección pública de la organización y no se puede reutilizar después. Minúsculas, números y guiones.">
            <input id="slug" name="slug" type="text" class="input" maxlength="80" required autocapitalize="none" spellcheck="false" data-slug
                   value="{{ old('slug', $organizacion->slug) }}"
                   aria-describedby="slug-ayuda slug-direccion @error('slug') slug-error @enderror"
                   @error('slug') aria-invalid="true" @enderror>
            {{-- RN-30: la dirección pública que va a quedar, para que se vea que es permanente. Sin JavaScript muestra la forma; con él, sigue lo que se escribe. --}}
            <p id="slug-direccion" class="help break-all">Quedará en {{ url('/') }}/<strong data-slug-destino>{{ old('slug') ?: 'tu-slug' }}</strong></p>
        </x-ui.field>
    @endif

    <x-ui.field name="correo_contacto" label="Correo de contacto" class="field-row">
        <input id="correo_contacto" name="correo_contacto" type="email" class="input" maxlength="100"
               value="{{ old('correo_contacto', $organizacion->correo_contacto) }}"
               @error('correo_contacto') aria-invalid="true" aria-describedby="correo_contacto-error" @enderror>
    </x-ui.field>

    <x-ui.field name="telefono" label="Teléfono">
        <input id="telefono" name="telefono" type="tel" class="input" maxlength="20"
               value="{{ old('telefono', $organizacion->telefono) }}"
               @error('telefono') aria-invalid="true" aria-describedby="telefono-error" @enderror>
    </x-ui.field>

    <div class="field-row field-wide flex items-start gap-4">
        @if ($organizacion->exists)
            <x-ui.org-logo :path="$organizacion->logo_path" :nombre="$organizacion->nombre_organizacion" :size="64" />
        @endif
        <div class="grid flex-1 gap-3">
            <x-ui.field name="logo" :label="$organizacion->exists ? 'Cambiar logo' : 'Logo'" help="PNG, JPG o WebP, hasta 2 MB. Si hay errores, volvé a seleccionar el archivo.">
                <input id="logo" name="logo" type="file" class="input-file" accept="image/png,image/jpeg,image/webp"
                       aria-describedby="logo-ayuda @error('logo') logo-error @enderror"
                       @error('logo') aria-invalid="true" @enderror>
            </x-ui.field>
            @if ($organizacion->exists && $organizacion->logo_path)
                <div class="flex min-h-control items-center gap-3">
                    <input id="quitar_logo" type="checkbox" name="quitar_logo" value="1" class="checkbox" @checked(old('quitar_logo'))>
                    <label for="quitar_logo" class="text-sm">Quitar logo</label>
                </div>
            @endif
        </div>
    </div>

    {{-- Un solo selector con el par plan–modalidad: solo se puede elegir una tarifa que existe. El valor es «id_plan-id_modalidad». --}}
    @php
        $errorDelPar = $errors->first('id_modalidad') ?: $errors->first('id_plan');
        $parElegido = old('plan_tarifa', $organizacion->exists ? $organizacion->id_plan.'-'.$organizacion->id_modalidad : '');
    @endphp
    <div class="field-row">
        {{-- Anclas para el resumen de errores, que enlaza al campo que falló (id_plan o id_modalidad). --}}
        <span id="id_modalidad"></span>
        <label for="id_plan" class="label">Plan y modalidad de cobro <span class="text-danger-fg" aria-hidden="true">*</span></label>
        <select id="id_plan" name="plan_tarifa" class="select" required
                aria-describedby="id_plan-ayuda @if ($errorDelPar) id_plan-error @endif"
                @if ($errorDelPar) aria-invalid="true" @endif>
            <option value="">Elegí una tarifa</option>
            @foreach ($tarifas as $tarifa)
                <option value="{{ $tarifa['valor'] }}" @selected($parElegido === $tarifa['valor'])>{{ $tarifa['etiqueta'] }}</option>
            @endforeach
        </select>
        <p id="id_plan-ayuda" class="help">Solo aparecen los planes con tarifa en esa modalidad; el precio sale de la tarifa. Las tarifas se administran en cada plan.</p>
        @if ($errorDelPar)
            <p id="id_plan-error" class="field-error">{{ $errorDelPar }}</p>
        @endif
    </div>

    <x-ui.field name="fecha_vencimiento" label="Fecha de vencimiento" help="Vacío = no vence.">
        <input id="fecha_vencimiento" name="fecha_vencimiento" type="date" class="input"
               value="{{ old('fecha_vencimiento', $organizacion->fecha_vencimiento?->toDateString()) }}"
               aria-describedby="fecha_vencimiento-ayuda @error('fecha_vencimiento') fecha_vencimiento-error @enderror"
               @error('fecha_vencimiento') aria-invalid="true" @enderror>
    </x-ui.field>

    @unless ($organizacion->exists)
        {{-- Al editar no se cambia: activar y suspender es una acción aparte. --}}
        <div class="field-row flex min-h-control items-center gap-3">
            <input id="activa" type="checkbox" name="activa" value="1" class="checkbox"
                   @checked(old('activa', $organizacion->activa))>
            <label for="activa" class="text-sm">Organización activa</label>
        </div>

        {{-- RN-29: la organización nace con su primer Administrador. Solo al crear; el rol no se elige, siempre es Administrador de organización. --}}
        <fieldset class="field-row field-wide border-t border-border pt-4">
            <legend class="text-base font-semibold">Primer administrador</legend>
            <p class="mb-4 text-meta text-ink-muted">Será el Administrador de organización de esta organización y podrá crear al resto del equipo. El nombre de usuario es único en toda la plataforma.</p>

            <div class="field-grid">
                <x-ui.field name="admin_name" label="Nombre completo" required>
                    <input id="admin_name" name="admin_name" type="text" class="input" maxlength="150" required autocomplete="off"
                           value="{{ old('admin_name') }}"
                           @error('admin_name') aria-invalid="true" aria-describedby="admin_name-error" @enderror>
                </x-ui.field>

                <x-ui.field name="admin_username" label="Nombre de usuario" help="Si lo dejás vacío, será el slug seguido de «-admin». Letras, números, punto, guion y guion bajo.">
                    <input id="admin_username" name="admin_username" type="text" class="input" maxlength="50" autocapitalize="none" spellcheck="false" autocomplete="off" data-usuario-derivado
                           value="{{ old('admin_username') }}"
                           aria-describedby="admin_username-ayuda @error('admin_username') admin_username-error @enderror"
                           @error('admin_username') aria-invalid="true" @enderror>
                </x-ui.field>

                <x-ui.field name="admin_password" label="Contraseña" required help="Mínimo 8 caracteres." class="field-row">
                    <input id="admin_password" name="admin_password" type="password" class="input" maxlength="72" required autocomplete="new-password"
                           aria-describedby="admin_password-ayuda @error('admin_password') admin_password-error @enderror"
                           @error('admin_password') aria-invalid="true" @enderror>
                </x-ui.field>
                <x-ui.field name="admin_password_confirmation" label="Repetir contraseña" required>
                    <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" class="input" maxlength="72" required autocomplete="new-password">
                </x-ui.field>
            </div>
        </fieldset>
    @endunless
</div>
