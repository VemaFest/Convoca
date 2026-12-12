{{--
    MOLDE F1 · Formulario estándar (docs/diseno.md §4.5).
    Se copia a resources/views/<entidad>/_form.blade.php o create/edit. Una columna
    por defecto; dos campos solo si son pareja natural. Un solo botón primario.
--}}
@extends('layouts.app')

@section('titulo', 'Nuevo evento')

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('moldes.listado') }}">Eventos</a> / <span aria-current="page">Nuevo evento</span>
    </nav>
    <h1 class="text-2xl font-bold">Nuevo evento</h1>
    <p class="mb-6 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>

    <x-ui.error-summary />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto]">
        <form method="POST" action="{{ route('moldes.formulario.store') }}" class="card card-body w-full max-w-form" novalidate>
            @csrf

            <div class="grid gap-4">
                <h2 class="section-title mb-0">Datos del evento</h2>

                <x-ui.field name="nombre_evento" label="Nombre" required>
                    <input id="nombre_evento" name="nombre_evento" type="text" class="input" required
                           value="{{ old('nombre_evento') }}"
                           @error('nombre_evento') aria-invalid="true" aria-describedby="nombre_evento-error" @enderror>
                </x-ui.field>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field name="fecha_inicio" label="Inicio" required>
                        <input id="fecha_inicio" name="fecha_inicio" type="date" class="input" required
                               value="{{ old('fecha_inicio') }}"
                               @error('fecha_inicio') aria-invalid="true" aria-describedby="fecha_inicio-error" @enderror>
                    </x-ui.field>
                    <x-ui.field name="fecha_fin" label="Fin" required>
                        <input id="fecha_fin" name="fecha_fin" type="date" class="input" required
                               value="{{ old('fecha_fin') }}"
                               @error('fecha_fin') aria-invalid="true" aria-describedby="fecha_fin-error" @enderror>
                    </x-ui.field>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field name="cupo" label="Cupo" help="Vacío = sin límite de cupo.">
                        <input id="cupo" name="cupo" type="number" min="1" class="input"
                               value="{{ old('cupo') }}" aria-describedby="cupo-ayuda @error('cupo') cupo-error @enderror"
                               @error('cupo') aria-invalid="true" @enderror>
                    </x-ui.field>
                    <x-ui.field name="costo" label="Costo">
                        <div class="input-group">
                            <span class="addon">L</span>
                            <input id="costo" name="costo" type="number" min="0" step="0.01" class="input"
                                   value="{{ old('costo') }}"
                                   @error('costo') aria-invalid="true" aria-describedby="costo-error" @enderror>
                        </div>
                    </x-ui.field>
                </div>

                <x-ui.field name="descripcion" label="Descripción">
                    <textarea id="descripcion" name="descripcion" rows="4" class="textarea">{{ old('descripcion') }}</textarea>
                </x-ui.field>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
                <a href="{{ route('moldes.listado') }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar evento</button>
            </div>
        </form>

        {{-- aside: solo contexto que cambia la decisión (estado, límite del plan). Opcional. --}}
        <aside class="card card-body h-fit lg:w-aside" aria-label="Contexto">
            <h2 class="section-title">Límite del plan</h2>
            <p class="text-sm">Esta organización usa <strong>3</strong> de <strong>10</strong> eventos.</p>
        </aside>
    </div>
@endsection
