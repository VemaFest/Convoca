@extends('layouts.portal')

@section('titulo', 'Inscripción · '.$evento->nombre_evento)

@section('contenido')
    <div>
        <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
            <a href="{{ route('portal.cartelera', $organizacion->slug) }}">Eventos</a> / <span aria-current="page">Inscripción</span>
        </nav>
        <h1 class="text-2xl font-bold">Inscripción a {{ $evento->nombre_evento }}</h1>
        <p class="mt-1 text-ink-muted">{{ $evento->fecha_inicio->format('d/m/Y H:i') }} · {{ $evento->costoParaMostrar() }}</p>
    </div>

    @if (! $abierto)
        <section class="card card-body">
            <p class="font-semibold">Las inscripciones de este evento están cerradas.</p>
            <p class="mt-1"><a href="{{ route('portal.cartelera', $organizacion->slug) }}" class="btn-link">Ver los eventos abiertos</a></p>
        </section>
    @else
        @if ($lleno)
            <p class="alert alert-warning">El cupo está lleno. Si te inscribís quedás en la lista de espera y la organización te avisa si se libera un lugar.</p>
        @endif

        <x-ui.error-summary />

        <form method="post" action="{{ route('portal.inscripcion.create', [$organizacion->slug, $evento->id_evento]) }}" class="card card-body w-full max-w-form">
            @csrf

            {{-- Campo trampa: ni se ve, ni recibe foco, ni lo lee un lector de pantalla. --}}
            <div class="hidden" aria-hidden="true">
                <label for="sitio_web">Dejá este campo vacío</label>
                <input id="sitio_web" name="sitio_web" type="text" tabindex="-1" autocomplete="off">
            </div>

            <h2 class="section-title">Tus datos</h2>
            <div class="field-grid">
                @include('portal._campo', ['nombre' => 'nombres', 'etiqueta' => 'Nombres', 'requerido' => true, 'autocompletar' => 'given-name'])
                @include('portal._campo', ['nombre' => 'apellidos', 'etiqueta' => 'Apellidos', 'requerido' => true, 'autocompletar' => 'family-name'])
                <x-ui.field name="id_sexo" label="Sexo" required>
                    <select id="id_sexo" name="id_sexo" class="select" required @error('id_sexo') aria-invalid="true" aria-describedby="id_sexo-error" @enderror>
                        <option value="">Elegí una opción</option>
                        @foreach ($sexos as $id => $nombre)
                            <option value="{{ $id }}" @selected((string) old('id_sexo') === (string) $id)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </x-ui.field>
                @include('portal._campo', ['nombre' => 'fecha_nacimiento', 'etiqueta' => 'Fecha de nacimiento', 'tipo' => 'date', 'autocompletar' => 'bday'])
                @include('portal._campo', ['nombre' => 'identidad', 'etiqueta' => 'Identidad', 'maximo' => 20])
                @include('portal._campo', ['nombre' => 'correo_electronico', 'etiqueta' => 'Correo electrónico', 'tipo' => 'email', 'requerido' => true, 'ayuda' => 'Ahí te llega tu entrada.', 'autocompletar' => 'email'])
                @include('portal._campo', ['nombre' => 'telefono', 'etiqueta' => 'Teléfono', 'tipo' => 'tel', 'maximo' => 20, 'requerido' => true, 'autocompletar' => 'tel'])
            </div>

            <h2 class="section-title mt-6">Contacto de emergencia (opcional)</h2>
            <p class="mb-3 text-meta text-ink-muted">Si lo agregás, escribí el nombre y el teléfono.</p>
            <div class="field-grid">
                @include('portal._campo', ['nombre' => 'nombre_contacto', 'etiqueta' => 'Nombre', 'maximo' => 150])
                @include('portal._campo', ['nombre' => 'parentesco', 'etiqueta' => 'Parentesco', 'maximo' => 50])
                @include('portal._campo', ['nombre' => 'telefono_contacto', 'etiqueta' => 'Teléfono', 'tipo' => 'tel', 'maximo' => 20])
            </div>

            {{-- RNF-30: qué se hace con estos datos. --}}
            <p class="mt-6 text-meta text-ink-muted">
                {{ $organizacion->nombre_organizacion }} usará estos datos solo para organizar el evento: tu inscripción, el control
                de entrada y, si hace falta, avisar a tu contacto de emergencia.
            </p>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="submit" class="btn btn-cta">{{ $lleno ? 'Anotarme en la lista de espera' : 'Inscribirme' }}</button>
                <a href="{{ route('portal.evento', [$organizacion->slug, $evento->id_evento]) }}" class="btn btn-secondary">Volver al evento</a>
            </div>
        </form>
    @endif
@endsection
