{{-- Restablecer la contraseña de un usuario, UNA vez: la dibujan igual la página y el diálogo. Recibe $usuario. --}}
<form method="POST" action="{{ route('usuarios.restablecer', $usuario) }}" novalidate>
    @csrf
    @method('PATCH')

    <div class="field-grid">
        <x-ui.field name="password" label="Nueva contraseña" required help="Mínimo 8 caracteres.">
            <input id="password" name="password" type="password" class="input" maxlength="72" required autocomplete="new-password"
                   aria-describedby="password-ayuda @error('password') password-error @enderror"
                   @error('password') aria-invalid="true" @enderror>
        </x-ui.field>
        <x-ui.field name="password_confirmation" label="Repetir contraseña" required>
            <input id="password_confirmation" name="password_confirmation" type="password" class="input" maxlength="72" required autocomplete="new-password">
        </x-ui.field>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
        <a href="{{ route('usuarios.index') }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-primary">Restablecer contraseña</button>
    </div>
</form>
