@extends('layouts.app')

@section('titulo', 'Inicio')
@section('tema', 'anden')

@section('contenido')
    <h1 class="mb-4 font-bold">Hola, {{ auth()->user()->name }}</h1>
    @can('viewAny', App\Models\AsistenciaEvento::class)
        <section class="salida" aria-label="Registro de entrada">
            <p class="titulo-salida min-w-0 flex-[1_1_16rem]">¿Recibiendo gente?</p>
            <a href="{{ route('registro-entrada.index') }}" class="btn btn-primary w-full sm:w-auto">Registrar entradas</a>
        </section>
    @endcan
@endsection
