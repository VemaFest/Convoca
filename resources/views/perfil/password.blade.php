@extends('layouts.app')

@section('titulo', 'Cambiar mi contraseña')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Mi cuenta / <span aria-current="page">Cambiar contraseña</span>
    </nav>
    <h1 class="text-2xl font-bold">Cambiar mi contraseña</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Se cerrarán tus otras sesiones abiertas y se revocarán tus tokens de la API. Esta sesión sigue abierta.</p>

    <x-ui.error-summary />

    {{-- RF-MT-16: hasta cambiarla, ninguna otra pantalla responde (middleware ExigeCambioDePassword). --}}
    @if (auth()->user()->debeCambiarPassword())
        <div class="alert alert-warning mb-4 max-w-form" role="alert">
            Antes de seguir tenés que cambiar tu contraseña. La «actual» es la que te dieron.
        </div>
    @endif

    <form method="POST" action="{{ route('perfil.password.cambiar') }}" class="card card-body w-full max-w-form" novalidate>
        @csrf
        @method('PUT')

        {{-- El hueco arriba a la derecha es DELIBERADO, no un descuido: la contraseña actual es otra idea y va sola en su fila.
             Ponerla al lado de la nueva es el «arreglo» que NO se hace: en este formulario equivocarse de casilla cuesta caro. --}}
        <div class="field-grid">
            <x-ui.field name="current_password" label="Contraseña actual" required>
                <input id="current_password" name="current_password" type="password" class="input" maxlength="255" required autocomplete="current-password"
                       @error('current_password') aria-describedby="current_password-error" aria-invalid="true" @enderror>
            </x-ui.field>
            <x-ui.field name="password" label="Nueva contraseña" required help="Mínimo 8 caracteres." class="field-row">
                <input id="password" name="password" type="password" class="input" maxlength="72" required autocomplete="new-password"
                       aria-describedby="password-ayuda @error('password') password-error @enderror"
                       @error('password') aria-invalid="true" @enderror>
            </x-ui.field>
            <x-ui.field name="password_confirmation" label="Repetir contraseña nueva" required>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input" maxlength="72" required autocomplete="new-password">
            </x-ui.field>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
            <a href="{{ route('inicio') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Cambiar contraseña</button>
        </div>
    </form>
@endsection
