@extends('layouts.minimal')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <form method="POST" action="{{ route('login.store') }}" class="card card-body w-full" novalidate>
        @csrf
        <h1 class="mb-6 text-2xl font-bold">Iniciar sesión</h1>

        <div class="mb-4">
            <label for="username" class="label">Usuario</label>
            <input id="username" name="username" type="text" class="input" value="{{ old('username') }}"
                   autocomplete="username" autofocus required
                   @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
            @error('username')
                <p id="username-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label for="password" class="label">Contraseña</label>
            <input id="password" name="password" type="password" class="input"
                   autocomplete="current-password" required
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <p id="password-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-full">Entrar</button>
    </form>
@endsection
