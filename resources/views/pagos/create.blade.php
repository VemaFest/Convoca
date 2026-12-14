@extends('layouts.app')

@section('titulo', 'Registrar pago de '.$inscripcion->participante->nombreCompleto())

@section('contenido')
    <nav aria-label="Migas" class="mb-2 text-meta text-ink-muted">
        <a href="{{ route('eventos.inscripciones.index', $inscripcion->evento) }}">Inscripciones</a> / <a href="{{ route('inscripciones.show', $inscripcion) }}">{{ $inscripcion->participante->nombreCompleto() }}</a> / <span aria-current="page">Registrar pago</span>
    </nav>
    <h1 class="mb-6 text-2xl font-bold">Registrar pago de {{ $inscripcion->participante->nombreCompleto() }}</h1>

    <x-ui.error-summary />

    <div class="card card-body w-full max-w-form">
        <form method="POST" action="{{ route('inscripciones.pagos.store', $inscripcion) }}" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="field-grid">
                <x-ui.field name="monto" label="Monto (L)" required :help="'Saldo pendiente: L '.number_format((float) $saldo, 2)">
                    <input id="monto" name="monto" type="number" step="0.01" min="0.01" inputmode="decimal" class="input" required value="{{ old('monto', $saldo) }}"
                           aria-describedby="monto-ayuda @error('monto') monto-error @enderror" @error('monto') aria-invalid="true" @enderror>
                </x-ui.field>

                <x-ui.field name="fecha_pago" label="Fecha del pago" required>
                    <input id="fecha_pago" name="fecha_pago" type="date" class="input" required max="{{ now()->toDateString() }}" value="{{ old('fecha_pago', now()->toDateString()) }}"
                           @error('fecha_pago') aria-invalid="true" aria-describedby="fecha_pago-error" @enderror>
                </x-ui.field>

                <x-ui.field name="id_metodo_pago" label="Método de pago" required>
                    <select id="id_metodo_pago" name="id_metodo_pago" class="select" required
                            @error('id_metodo_pago') aria-invalid="true" aria-describedby="id_metodo_pago-error" @enderror>
                        @foreach ($metodos as $id => $nombre)
                            <option value="{{ $id }}" @selected((int) old('id_metodo_pago', App\Models\MetodoPago::EFECTIVO) === $id)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </x-ui.field>

                <x-ui.field name="referencia" label="Referencia">
                    <input id="referencia" name="referencia" type="text" class="input" maxlength="80" value="{{ old('referencia') }}"
                           @error('referencia') aria-invalid="true" aria-describedby="referencia-error" @enderror>
                </x-ui.field>

                <x-ui.field name="comprobante" label="Comprobante (JPG, PNG o PDF, hasta 4 MB)" class="field-wide">
                    <input id="comprobante" name="comprobante" type="file" class="input-file" accept=".jpg,.jpeg,.png,.pdf"
                           @error('comprobante') aria-invalid="true" aria-describedby="comprobante-error" @enderror>
                </x-ui.field>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
                <a href="{{ route('inscripciones.show', $inscripcion) }}" class="btn btn-ghost">Cancelar</a>
                <button type="submit" class="btn btn-primary">Registrar pago</button>
            </div>
        </form>
    </div>
@endsection
