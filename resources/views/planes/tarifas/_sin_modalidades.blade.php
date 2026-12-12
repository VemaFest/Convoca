{{-- Este plan ya tiene una tarifa en cada modalidad: no hay nada que crear. Lo dibujan igual la página y el diálogo. Recibe $plan. --}}
<p class="font-semibold">Este plan ya tiene una tarifa en cada modalidad de cobro.</p>
<p class="mt-1 text-ink-muted">Las de la papelera cuentan: si falta alguna, restauralas desde ahí.</p>
<a href="{{ route('planes.tarifas.index', $plan) }}" class="btn btn-secondary mt-4 self-start" data-dialogo-cerrar>Volver a las tarifas</a>
