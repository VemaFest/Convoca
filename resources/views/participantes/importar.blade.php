@extends('layouts.app')

@section('titulo', 'Importar participantes')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('participantes.index') }}">Participantes</a> / <span aria-current="page">Importar</span>
    </nav>
    <h1 class="mb-6 text-2xl font-bold">Importar participantes</h1>

    @if ($informe !== null)
        <section class="card card-body mb-5" aria-labelledby="resultado">
            <h2 id="resultado" class="section-title">Resultado</h2>
            <p>Entraron <strong>{{ $informe['aceptadas'] }}</strong> y se rechazaron <strong>{{ count($informe['rechazadas']) }}</strong>.</p>
        </section>
        @if ($informe['rechazadas'] !== [])
            <div class="card mb-5 overflow-hidden">
                <div class="table-wrap">
                    <table class="table table-apilada">
                        <caption class="sr-only">Filas rechazadas</caption>
                        <thead><tr><th scope="col">Fila</th><th scope="col">Nombre</th><th scope="col">Motivo</th></tr></thead>
                        <tbody>
                            @foreach ($informe['rechazadas'] as $rechazada)
                                <tr>
                                    <td data-label="Fila">{{ $rechazada['fila'] }}</td>
                                    <td data-label="Nombre">{{ $rechazada['nombre'] ?: '—' }}</td>
                                    <td>{{ implode(' ', $rechazada['errores']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    <form method="post" action="{{ route('participantes.importar.store') }}" enctype="multipart/form-data" class="card card-body max-w-form">
        @csrf
        <label for="archivo" class="label">Archivo CSV o Excel</label>
        <input id="archivo" type="file" name="archivo" accept=".csv,.xlsx" class="input-file" required aria-describedby="ayuda-archivo">
        @error('archivo')
            <p class="field-error">{{ $message }}</p>
        @enderror
        <p id="ayuda-archivo" class="help">
            La primera fila lleva los títulos: <strong>nombres, apellidos, sexo</strong> (obligatorios), identidad, correo, telefono y
            fecha_nacimiento (31/05/2008). Sexo: Masculino o Femenino. Hasta {{ number_format(App\Services\ImportarParticipantesService::MAX_FILAS) }} filas y 2 MB.
        </p>
        <p class="mt-4 flex flex-wrap items-center justify-between gap-3">
            {{-- Un data: URL: sin ruta nueva y sin JavaScript. --}}
            <a href="data:text/csv;charset=utf-8,%EF%BB%BFnombres%2Capellidos%2Csexo%2Cidentidad%2Ccorreo%2Ctelefono%2Cfecha_nacimiento%0A" download="participantes.csv" class="btn-link">Descargar plantilla</a>
            <button type="submit" class="btn btn-primary">Importar</button>
        </p>
    </form>
@endsection
