{{-- Los límites y lo que incluye se leen en vivo: cambiar el plan les aplica de inmediato. Recibe $usan. --}}
@if ($usan > 0)
    <p class="alert alert-warning mb-4">
        {{ $usan === 1 ? '1 organización usa este plan' : "{$usan} organizaciones usan este plan" }}. Lo que cambiés acá les aplica de inmediato.
    </p>
@endif
