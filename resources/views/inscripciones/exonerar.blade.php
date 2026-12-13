@extends(App\Support\Dialogo::layout())

@section('titulo', 'Exonerar a '.$inscripcion->participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.inscripciones.index', $inscripcion->evento) }}">Inscripciones</a> / <a href="{{ route('inscripciones.show', $inscripcion) }}">{{ $inscripcion->participante->nombreCompleto() }}</a> / <span aria-current="page">Exonerar</span>
    </nav>
    <h1 class="mb-6 text-2xl font-bold">Exonerar a {{ $inscripcion->participante->nombreCompleto() }}</h1>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        @include('inscripciones._exonerar')
    </div>
@endsection

@section('dialogo')
    <x-ui.dialogo :titulo="'Exonerar a '.$inscripcion->participante->nombreCompleto()">
        @include('inscripciones._exonerar')
    </x-ui.dialogo>
@endsection
