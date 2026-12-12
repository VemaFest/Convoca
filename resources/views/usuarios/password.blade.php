@extends('layouts.app')

@section('titulo', 'Restablecer contraseña')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Usuarios / <span aria-current="page">Restablecer contraseña</span>
    </nav>
    <h1 class="text-2xl font-bold">Restablecer la contraseña de «{{ $usuario->name }}»</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Se cerrarán sus sesiones abiertas y se revocarán sus tokens de la API.</p>

    <x-ui.error-summary />

    <form method="POST" action="{{ route('usuarios.restablecer', $usuario) }}" class="card card-body mx-auto w-full max-w-form" novalidate>
        @csrf
        @method('PATCH')

        <div class="grid gap-4 sm:grid-cols-2">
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
            <a href="{{ route('usuarios.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">Restablecer contraseña</button>
        </div>
    </form>
@endsection
