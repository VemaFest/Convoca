<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Iniciar sesión · {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-canvas text-ink">
        <main class="mx-auto flex min-h-screen max-w-form items-center px-4">
            <form method="POST" action="{{ route('login.store') }}" class="card card-body w-full" novalidate>
                @csrf
                <h1 class="mb-6 text-2xl font-semibold">Iniciar sesión</h1>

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
        </main>
    </body>
</html>
