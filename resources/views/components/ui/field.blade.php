@props(['name', 'label', 'help' => null, 'required' => false])
@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
    $vaciado = in_array($name, session(App\Support\Dialogo::VACIADOS, []), true);
@endphp
{{-- El control del slot lleva id, name, required, aria-invalid y aria-describedby (ver diseno.md §4.5). --}}
<div {{ $attributes->except('id') }}>
    <label for="{{ $id }}" class="label">
        {{ $label }}
        @if ($required)
            <span class="text-danger-fg" aria-hidden="true">*</span>
        @endif
    </label>
    {{ $slot }}
    @if ($help)
        <p id="{{ $id }}-ayuda" class="help">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="field-error">{{ $error }}</p>
    @endif
    @if ($vaciado)
        {{-- Una contraseña escrita nunca vuelve al formulario (Dialogo::NO_REFLEJAR): se dice, para que no parezca un olvido. --}}
        <p id="{{ $id }}-vaciado" class="field-aviso">Por seguridad este campo se vació. Volvé a escribirlo.</p>
    @endif
</div>
