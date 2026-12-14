@extends('layouts.app')

@section('titulo', 'Gafetes · '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <span aria-current="page">Gafetes</span>
    </nav>
    <h1 class="mb-6 text-2xl font-bold">Gafetes</h1>

    <form method="GET" action="{{ route('eventos.gafetes', $evento) }}" class="card card-body w-full max-w-form">
        <div class="field-grid">
            <x-ui.field name="filtro" label="Inscritos a incluir">
                <select id="filtro" name="filtro" class="select">
                    @foreach (App\Queries\GafeteQuery::FILTROS as $valor => $texto)
                        <option value="{{ $valor }}" @selected($filtro === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field name="formato" label="Tamaño de la entrada con QR">
                <select id="formato" name="formato" class="select">
                    <option value="credencial" @selected($formato === 'credencial')>Credencial (10 × 14 cm)</option>
                    <option value="media_carta" @selected($formato === 'media_carta')>Media carta</option>
                </select>
            </x-ui.field>
        </div>
        <div class="mt-5"><button type="submit" class="btn btn-secondary">Contar</button></div>
    </form>

    <section class="card card-body mt-5 w-full max-w-form" aria-labelledby="recepcion">
        <h2 id="recepcion" class="section-title">Gafetes para entregar en recepción</h2>
        @if ($personas === 0)
            <p>No hay nadie a quien imprimirle gafete con ese filtro.</p>
        @else
            <p>Son <strong>{{ $personas }}</strong> {{ $personas === 1 ? 'persona' : 'personas' }}, contando a los miembros de los comités. Sin código QR, nueve por hoja carta vertical.</p>
            <p class="mt-4 flex flex-wrap gap-3">
                @for ($parte = 1; $parte <= $partesRecepcion; $parte++)
                    <a href="{{ route('eventos.gafetes.recepcion', [$evento, 'filtro' => $filtro, 'parte' => $parte]) }}" class="btn btn-primary">{{ $partesRecepcion === 1 ? 'Descargar PDF' : "Parte {$parte}" }}</a>
                @endfor
            </p>
        @endif
    </section>

    <section class="card card-body mt-5 w-full max-w-form" aria-labelledby="con-qr">
        <h2 id="con-qr" class="section-title">Entradas con QR impresas</h2>
        @if ($total === 0)
            <p>No hay ninguna inscripción con ese filtro.</p>
        @else
            <p>La entrada llega por correo al confirmar la inscripción. Imprimí estas solo para quien no tiene correo: son <strong>{{ $total }}</strong>, dos por hoja.</p>
            <p class="mt-4 flex flex-wrap gap-3">
                @for ($parte = 1; $parte <= $partes; $parte++)
                    <a href="{{ route('eventos.gafetes.descargar', [$evento, 'filtro' => $filtro, 'formato' => $formato, 'parte' => $parte]) }}" class="btn btn-secondary">{{ $partes === 1 ? 'Descargar entradas' : "Entradas, parte {$parte}" }}</a>
                @endfor
            </p>
        @endif
    </section>
@endsection
