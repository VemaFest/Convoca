{{-- Campos del usuario, compartidos por create y edit. Molde F1. Nombre y nombre de usuario son pareja (quién es); la contraseña y su repetición, otra pareja; los roles, otra idea. Recibe $usuario, $rolesAsignables y $rolesDelUsuario. --}}
<div class="field-grid">
    <x-ui.field name="name" label="Nombre" required>
        <input id="name" name="name" type="text" class="input" maxlength="150" required
               value="{{ old('name', $usuario->name) }}"
               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    </x-ui.field>

    @if ($usuario->exists)
        {{-- El nombre de usuario es con el que inicia sesión y no se cambia. --}}
        <div>
            <span class="label">Nombre de usuario</span>
            <p class="font-medium">{{ $usuario->username }}</p>
            <p class="help">Con él inicia sesión y no se puede cambiar.</p>
        </div>
    @else
        <x-ui.field name="username" label="Nombre de usuario" required help="Único en toda la plataforma. Letras, números, punto, guion y guion bajo.">
            <input id="username" name="username" type="text" class="input" maxlength="50" required autocapitalize="none" spellcheck="false"
                   value="{{ old('username') }}"
                   aria-describedby="username-ayuda @error('username') username-error @enderror"
                   @error('username') aria-invalid="true" @enderror>
        </x-ui.field>

        <x-ui.field name="password" label="Contraseña" required help="Mínimo 8 caracteres." class="field-row">
            <input id="password" name="password" type="password" class="input" maxlength="72" required autocomplete="new-password"
                   aria-describedby="password-ayuda @error('password') password-error @enderror"
                   @error('password') aria-invalid="true" @enderror>
        </x-ui.field>
        <x-ui.field name="password_confirmation" label="Repetir contraseña" required>
            <input id="password_confirmation" name="password_confirmation" type="password" class="input" maxlength="72" required autocomplete="new-password">
        </x-ui.field>
    @endif

    <x-ui.field name="id_participante" label="Participante vinculado" help="Opcional. Para que esa persona vea lo suyo con este usuario." class="field-row">
        <select id="id_participante" name="id_participante" class="select" aria-describedby="id_participante-ayuda @error('id_participante') id_participante-error @enderror"
                @error('id_participante') aria-invalid="true" @enderror>
            <option value="">Ninguno</option>
            @foreach ($participantes as $id => $nombre)
                <option value="{{ $id }}" @selected((string) old('id_participante', $usuario->id_participante) === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </x-ui.field>

    <fieldset class="field-row">
        <legend class="label">Roles <span class="text-danger-fg" aria-hidden="true">*</span></legend>
        <div class="grid">
            @foreach ($rolesAsignables as $rol)
                <label class="flex min-h-control items-center gap-3">
                    <input type="checkbox" name="roles[]" value="{{ $rol->value }}" class="checkbox"
                           @checked(in_array($rol->value, session()->hasOldInput() ? (array) old('roles') : $rolesDelUsuario, true))>
                    <span>{{ $rol->value }}<span class="block text-meta text-ink-muted">{{ $rol->queHace() }}</span></span>
                </label>
            @endforeach
        </div>
        @error('roles')
            <p id="roles-error" class="field-error">{{ $message }}</p>
        @enderror
        @error('roles.*')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </fieldset>
</div>
