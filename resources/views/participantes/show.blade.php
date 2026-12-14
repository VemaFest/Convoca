@extends('layouts.app')

@section('titulo', $participante->nombreCompleto())

@section('contenido')
    @include('participantes._encabezado', ['participante' => $participante, 'pestana' => 'datos'])

    @can('update', $participante)
        <div class="mb-6 flex flex-wrap gap-3">
            <a href="{{ route('participantes.edit', $participante) }}" class="btn btn-secondary" data-dialogo>Editar</a>
        </div>
    @endcan

    <div class="grid items-start gap-4 xl:grid-cols-2">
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
                    <dd class="break-words {{ $valor === null ? 'cell-empty' : '' }}">
                        @if ($rotulo === 'Teléfono' && $valor !== null)
                            <a href="tel:{{ preg_replace('/[^\d+]/', '', $valor) }}" class="btn-link -ml-2">{{ $valor }}</a>
                        @else
                            {{ $valor ?? 'Sin dato' }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>

    @can('viewAny', App\Models\ContactoEmergencia::class)
        <section class="card card-body w-full max-w-form" aria-labelledby="a-quien-avisar">
            <h2 id="a-quien-avisar" class="section-title">A quién avisar</h2>
            @forelse ($participante->contactos->take(3) as $contacto)
                <dl class="dato">
                    <dt>{{ $contacto->nombre_contacto }}{{ $contacto->parentesco === null ? '' : ' · '.$contacto->parentesco }}</dt>
                    <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $contacto->telefono) }}" class="btn-link">{{ $contacto->telefono }}</a></dd>
                </dl>
            @empty
                <p class="cell-empty">No tiene contactos de emergencia.</p>
                @can('create', App\Models\ContactoEmergencia::class)
                    <a href="{{ route('participantes.contactos.create', $participante) }}" class="btn btn-secondary mt-3" data-dialogo>Agregar contacto</a>
                @endcan
            @endforelse
        </section>
    @endcan
    </div>

    @can('delete', $participante)
        <div class="zona-peligro mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
            <p class="text-ink-muted">Eliminarlo lo manda a la papelera.</p>
            <a href="{{ route('participantes.eliminar', $participante) }}" class="btn btn-secondary" data-dialogo>Eliminar participante</a>
        </div>
    @endcan
@endsection
