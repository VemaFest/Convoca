{{-- A quién toca el cambio. Recibe $usan. --}}
@if ($usan > 0)
    <p class="alert alert-warning mb-4">{{ $usan === 1 ? '1 organización tiene' : "{$usan} organizaciones tienen" }} esta tarifa: verán el precio nuevo.</p>
@endif
