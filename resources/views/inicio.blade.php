@extends('layouts.app')

@section('titulo', 'Inicio')

@section('contenido')
    <h1 class="text-2xl font-bold">Hola, {{ auth()->user()->name }}</h1>
@endsection
