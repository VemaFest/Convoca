@extends('layouts.acceso')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <form method="POST" action="{{ route('login.store') }}" class="gafete-cuerpo" novalidate>
        @csrf
        <h1 class="gafete-titulo">Iniciar sesión</h1>

        <x-ui.field name="username" label="Usuario" class="mb-4">
            <input id="username" name="username" type="text" class="input" value="{{ old('username') }}"
                   autocomplete="username" autofocus required
                   @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
        </x-ui.field>

        <x-ui.field name="password" label="Contraseña" class="mb-6">
            <input id="password" name="password" type="password" class="input"
                   autocomplete="current-password" required
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        </x-ui.field>

        <button type="submit" class="btn btn-primary w-full">Entrar</button>

        <p class="help mt-4">¿Olvidaste tu contraseña? Pedile a quien administra tu organización que la restablezca.</p>
    </form>
@endsection
