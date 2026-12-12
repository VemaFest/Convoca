@extends('layouts.app')

@section('titulo', $plan->nombre_plan)

@section('contenido')
    @include('planes._encabezado', ['plan' => $plan, 'pestana' => 'datos'])

    <section class="card card-body max-w-form" aria-labelledby="datos-plan">
        <h2 id="datos-plan" class="section-title">Datos del plan</h2>

        <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="label">Máximo de eventos</dt>
                <dd class="{{ $plan->max_eventos === null ? 'cell-empty' : '' }}">{{ $plan->max_eventos ?? 'Sin límite' }}</dd>
            </div>
            <div>
                <dt class="label">Máximo de participantes</dt>
                <dd class="{{ $plan->max_participantes === null ? 'cell-empty' : '' }}">{{ $plan->max_participantes ?? 'Sin límite' }}</dd>
            </div>
            <div>
                <dt class="label">Gafetes con código QR</dt>
                <dd>{{ $plan->incluye_gafetes ? 'Incluye' : 'No incluye' }}</dd>
            </div>
            <div>
                <dt class="label">Informes y exportaciones</dt>
                <dd>{{ $plan->incluye_informes ? 'Incluye' : 'No incluye' }}</dd>
            </div>
        </dl>
    </section>
@endsection
