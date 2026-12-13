@extends('layouts.app')

@section('titulo', $participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('participantes.index') }}">Participantes</a> / <span aria-current="page">Detalle</span>
    </nav>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <h1 class="text-2xl font-bold">{{ $participante->nombreCompleto() }}</h1>
        <div class="flex flex-wrap items-center gap-3">
            @can('viewAny', App\Models\ContactoEmergencia::class)
                <a href="{{ route('participantes.contactos.index', $participante) }}" class="btn btn-secondary">Contactos de emergencia</a>
            @endcan
            @can('verHistorial', $participante)
                <a href="{{ route('participantes.historial', $participante) }}" class="btn btn-secondary">Historial de eventos</a>
            @endcan
            @can('update', $participante)
                <a href="{{ route('participantes.edit', $participante) }}" class="btn btn-secondary" data-dialogo>Editar</a>
            @endcan
        </div>
    </div>

    <section class="card card-body w-full max-w-form" aria-labelledby="datos-participante">
        <h2 id="datos-participante" class="section-title">Datos del participante</h2>

        <dl class="field-grid">
            @foreach ([
                'Sexo' => $participante->sexo->nombre_sexo,
                'Edad' => $participante->edad() === null ? null : $participante->edad().' años',
                'Fecha de nacimiento' => $participante->fecha_nacimiento?->format('d/m/Y'),
                'Identidad' => $participante->identidad,
                'Teléfono' => $participante->telefono,
                'Correo electrónico' => $participante->correo_electronico,
            ] as $rotulo => $valor)
                <div>
                    <dt class="label">{{ $rotulo }}</dt>
                    <dd class="{{ $valor === null ? 'cell-empty' : '' }}">{{ $valor ?? 'Sin dato' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endsection
