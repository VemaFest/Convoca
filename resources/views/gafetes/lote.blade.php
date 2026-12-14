@extends('layouts.app')

@section('titulo', 'Gafetes · '.$evento->nombre_evento)

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.index') }}">Eventos</a> / <a href="{{ route('eventos.show', $evento) }}">{{ $evento->nombre_evento }}</a> / <span aria-current="page">Gafetes</span>
    </nav>
    <h1 class="mb-6 text-2xl font-bold">Gafetes</h1>

    <form method="GET" action="{{ route('eventos.gafetes', $evento) }}" class="card card-body w-full max-w-form">
        <div class="field-grid">
            <x-ui.field name="filtro" label="Para quiénes">
                <select id="filtro" name="filtro" class="select">
                    @foreach (App\Queries\GafeteQuery::FILTROS as $valor => $texto)
                        <option value="{{ $valor }}" @selected($filtro === $valor)>{{ $texto }}</option>
                    @endforeach
                </select>
            </x-ui.field>
            <x-ui.field name="formato" label="Tamaño">
                <select id="formato" name="formato" class="select">
                    <option value="credencial" @selected($formato === 'credencial')>Credencial (10 × 14 cm)</option>
                    <option value="media_carta" @selected($formato === 'media_carta')>Media carta</option>
                </select>
            </x-ui.field>
        </div>
        <div class="mt-5"><button type="submit" class="btn btn-secondary">Contar</button></div>
    </form>

    <section class="card card-body mt-5 w-full max-w-form" aria-labelledby="descarga">
        <h2 id="descarga" class="section-title">Descargar</h2>
        @if ($total === 0)
            <p>No hay ninguna inscripción con ese filtro.</p>
        @else
            <p>Son <strong>{{ $total }}</strong> {{ $total === 1 ? 'gafete' : 'gafetes' }}, dos por hoja carta horizontal. Puede tardar unos segundos.</p>
            @if ($partes > 1)
                <p class="help">Van en {{ $partes }} archivos de hasta {{ App\Services\GafetePdfService::POR_ARCHIVO }} gafetes.</p>
            @endif
            <p class="mt-4 flex flex-wrap gap-3">
                @for ($parte = 1; $parte <= $partes; $parte++)
                    <a href="{{ route('eventos.gafetes.descargar', [$evento, 'filtro' => $filtro, 'formato' => $formato, 'parte' => $parte]) }}" class="btn btn-primary">{{ $partes === 1 ? 'Descargar PDF' : "Parte {$parte}" }}</a>
                @endfor
            </p>
        @endif
    </section>
@endsection
