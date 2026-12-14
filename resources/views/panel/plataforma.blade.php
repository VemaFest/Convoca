@extends('layouts.app')

@section('titulo', 'Panel de la plataforma')
@section('tema', 'anden')

@php
    // Primero lo que todavía se puede evitar; después lo vencido, lo más reciente antes.
    $avisos = $porVencer->concat($vencidas->reverse())->values();
    $urgente = $avisos->first();
    $plazo = function (App\Models\Organizacion $o): string {
        $dias = (int) today()->diffInDays($o->fecha_vencimiento->copy()->startOfDay(), false);

        return match (true) {
            $dias < 0 => 'venció hace '.abs($dias).(abs($dias) === 1 ? ' día' : ' días'),
            $dias === 0 => 'vence hoy',
            default => 'vence en '.$dias.($dias === 1 ? ' día' : ' días'),
        };
    };
    $crear = auth()->user()->can('create', App\Models\Organizacion::class);
@endphp

@section('contenido')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-bold">Plataforma</h1>
            <p class="text-ink-muted">Hoy es {{ today()->format('d/m/Y') }}</p>
        </div>
        @if ($crear)
            <a href="{{ route('organizaciones.create') }}" class="btn btn-primary" data-dialogo>Nueva organización</a>
        @endif
    </div>

    @if ($urgente)
        <section class="salida mb-4" aria-label="Lo más urgente">
            <div>
                <p class="font-semibold">Plan que {{ $plazo($urgente) }}</p>
                <p class="hora">{{ $urgente->fecha_vencimiento->format('d/m') }}</p>
            </div>
            <div class="min-w-0 flex-[1_1_16rem]">
                <p class="titulo-salida break-words">{{ $urgente->nombre_organizacion }}</p>
                <p>Al vencer, su gente no puede entrar hasta que se renueve.</p>
            </div>
            <a href="{{ route('organizaciones.edit', $urgente) }}" class="btn btn-secondary w-full sm:w-auto" data-dialogo>Renovar</a>
        </section>
    @else
        <section class="salida salida-quieta mb-4" aria-label="Vencimientos">
            <p class="titulo-salida">Ningún plan vence pronto</p>
        </section>
    @endif

    <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="card card-body" aria-labelledby="por-organizacion">
            <h2 id="por-organizacion" class="section-title">Por organización</h2>
            <div class="table-wrap">
                <table class="table">
                    <caption class="sr-only">Organizaciones</caption>
                    <thead><tr><th scope="col">Organización</th><th scope="col">Estado</th><th scope="col" class="num hidden sm:table-cell">Eventos</th><th scope="col" class="num hidden sm:table-cell">Participantes</th></tr></thead>
                    <tbody>
                        @forelse ($organizaciones as $organizacion)
                            <tr>
                                <td><a href="{{ route('organizaciones.index', ['q' => $organizacion->nombre_organizacion]) }}" class="break-words">{{ $organizacion->nombre_organizacion }}</a></td>
                                <td><x-ui.badge :tono="$organizacion->tonoEstado()">{{ $organizacion->estado() }}</x-ui.badge></td>
                                <td class="num hidden sm:table-cell">{{ $organizacion->eventos_count }}</td>
                                <td class="num hidden sm:table-cell">{{ $organizacion->participantes_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Todavía no hay organizaciones. Creá la primera: necesita un plan con precio.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="flex min-w-0 flex-col gap-4">
            <section class="card card-body" aria-labelledby="totales">
                <h2 id="totales" class="section-title">En toda la plataforma</h2>
                <dl>
                    <div class="dato"><dt>Organizaciones activas</dt><dd class="cifra">{{ $activas }} de {{ $organizaciones->count() }}</dd></div>
                    <div class="dato"><dt>Eventos</dt><dd class="cifra">{{ $eventos }}</dd></div>
                    <div class="dato"><dt>Participantes</dt><dd class="cifra">{{ $participantes }}</dd></div>
                </dl>
            </section>

            <section class="card card-body" aria-labelledby="por-vencer">
                <h2 id="por-vencer" class="section-title">Planes por renovar</h2>
                @forelse ($avisos->take(6) as $organizacion)
                    <a href="{{ route('organizaciones.edit', $organizacion) }}" class="slot mt-2" data-dialogo>
                        <span class="cifra">{{ $organizacion->fecha_vencimiento->format('d/m') }}</span>
                        <span class="min-w-0 flex-1 break-words">{{ $organizacion->nombre_organizacion }}</span>
                        <span class="text-ink-muted">{{ $plazo($organizacion) }}</span>
                    </a>
                @empty
                    <p class="text-ink-muted">Ninguno vencido ni por vencer.</p>
                @endforelse
                @if ($avisos->count() > 6)
                    <p class="mt-3 text-meta text-ink-muted">Y {{ $avisos->count() - 6 }} más, en <a href="{{ route('organizaciones.index') }}">Organizaciones</a>.</p>
                @endif
            </section>
        </div>
    </div>
@endsection
