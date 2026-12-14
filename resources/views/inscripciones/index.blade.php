@extends('layouts.app')

@section('titulo', 'Inscripciones de '.$evento->nombre_evento)

@section('contenido')
    @include('eventos._encabezado', ['evento' => $evento, 'pestana' => 'inscripciones'])
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold">Inscripciones</h2>
            <p class="mt-1 text-meta text-ink-muted">
                {{ $confirmados }} {{ $confirmados === 1 ? 'confirmada' : 'confirmadas' }} · {{ $evento->cupo === null ? 'sin límite de cupo' : 'cupo de '.$evento->cupo }}
                @if (! $evento->admiteInscripciones())
                    · solo se inscribe con el evento Abierto
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            @if ($enEspera > 0)
                <a href="{{ route('eventos.inscripciones.index', ['evento' => $evento, 'estado' => App\Models\EstadoInscripcion::LISTA_ESPERA]) }}" class="btn btn-secondary">Lista de espera ({{ $enEspera }})</a>
            @endif
            <a href="{{ route('eventos.asistencia', $evento) }}" class="btn btn-secondary">Asistencia</a>
            @can('viewTrash', App\Models\Inscripcion::class)
                <a href="{{ route('eventos.inscripciones.papelera', $evento) }}" class="btn btn-secondary">Papelera</a>
            @endcan
            @can('create', App\Models\Inscripcion::class)
                @if ($evento->admiteInscripciones())
                    <a href="{{ route('eventos.inscripciones.create', $evento) }}" class="btn btn-primary">Inscribir participante</a>
                @endif
            @endcan
        </div>
    </div>

    <form data-list-form data-region="lista-inscripciones" method="get" class="list-filters">
        <div class="filter-search">
            <label for="q" class="label">Buscar</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" class="input" maxlength="100" placeholder="Nombre, identidad o correo">
        </div>
        <x-ui.mas-filtros />
        <div class="filter-item">
            <label for="estado" class="label">Estado</label>
            <select id="estado" name="estado" class="select">
                <option value="">Todos</option>
                @foreach ($estados as $id => $nombre)
                    <option value="{{ $id }}" @selected(request('estado') === (string) $id)>{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-item">
            <label for="pago" class="label">Pago</label>
            <select id="pago" name="pago" class="select">
                <option value="">Todos</option>
                @foreach (App\Http\Requests\Inscripcion\IndexInscripcionRequest::ESTADOS_DE_PAGO as $opcion)
                    <option value="{{ $opcion }}" @selected(request('pago') === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-item">
            <label for="asistencia" class="label">Asistencia</label>
            <select id="asistencia" name="asistencia" class="select">
                <option value="">Todas</option>
                @foreach (App\Http\Requests\Asistencia\IndexAsistenciaRequest::ASISTENCIAS as $opcion)
                    <option value="{{ $opcion }}" @selected(request('asistencia') === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-item-sm">
            <label for="per_page" class="label">Por página</label>
            <select id="per_page" name="per_page" class="select">
                @foreach (App\Http\Requests\Inscripcion\IndexInscripcionRequest::POR_PAGINA as $opcion)
                    <option value="{{ $opcion }}" @selected((int) request('per_page', 15) === $opcion)>{{ $opcion }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Aplicar</button>
        <a href="{{ route('eventos.inscripciones.index', $evento) }}" class="btn btn-secondary">Limpiar</a>
    </form>

    {{-- Canal de avisos de isc305: fuera de la región, sin contenido propio. --}}
    <p data-list-status aria-live="polite" class="mb-3 text-meta text-ink-muted empty:hidden"></p>

    <div data-list-region id="lista-inscripciones" class="card overflow-hidden">
        @include('inscripciones._tabla')
    </div>
@endsection
