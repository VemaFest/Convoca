@extends(App\Support\Dialogo::layout())

@section('titulo', 'Restablecer contraseña')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        Usuarios / <span aria-current="page">Restablecer contraseña</span>
    </nav>
    <h1 class="text-2xl font-bold">Restablecer la contraseña de «{{ $usuario->name }}»</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Se cerrarán sus sesiones abiertas y se revocarán sus tokens de la API.</p>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('usuarios._formulario_password')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'Restablecer la contraseña de «'.$usuario->name.'»'" subtitulo="Se cerrarán sus sesiones abiertas y se revocarán sus tokens de la API.">
        @include('usuarios._formulario_password')
    </x-ui.dialogo>
@endsection
