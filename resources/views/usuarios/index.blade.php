@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">Usuarios</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('create', App\Models\User::class)
                <a href="{{ route('usuarios.create') }}" class="btn btn-primary" data-dialogo>Nuevo usuario</a>
            @endcan
        </div>
    </div>

    @include('usuarios._filtros', ['region' => 'lista-usuarios', 'limpiar' => route('usuarios.index')])

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-usuarios" class="card overflow-hidden">
        @include('usuarios._tabla')
    </div>
@endsection
