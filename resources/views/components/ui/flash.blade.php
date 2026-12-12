@php
    $mensajes = [
        ['clave' => 'ok', 'clase' => 'alert-success', 'rol' => 'status'],
        ['clave' => 'aviso', 'clase' => 'alert-warning', 'rol' => 'status'],
        ['clave' => 'error', 'clase' => 'alert-danger', 'rol' => 'alert'],
    ];
@endphp
@foreach ($mensajes as $mensaje)
    @if (session()->has($mensaje['clave']))
        <div class="alert {{ $mensaje['clase'] }} mb-4" role="{{ $mensaje['rol'] }}">{{ session($mensaje['clave']) }}</div>
    @endif
@endforeach
