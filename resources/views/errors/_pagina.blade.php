@extends('layouts.minimal')

@section('titulo', $titulo)

@section('contenido')
    <div class="card card-body flex flex-col items-start gap-3">
        <p class="text-meta font-semibold text-ink-muted">Error {{ $codigo }}</p>
        <h1 class="text-2xl font-bold">{{ $titulo }}</h1>
        <p>{{ $mensaje }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary mt-2">Ir al inicio</a>
    </div>
@endsection
