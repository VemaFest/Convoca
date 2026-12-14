{{-- En teléfono los filtros van plegados para que los resultados se vean sin desplazarse. Es un <details>: funciona sin
     JavaScript y abrirlo no dispara `change`, así que el listado no se recarga. Va dentro de [data-list-form]. --}}
@php($activos = collect(request()->except(['q', 'page', 'per_page']))->contains(fn (mixed $valor): bool => filled($valor)))
<details class="mas-filtros" {{ $activos ? 'open' : '' }}>
    <summary class="btn btn-secondary">Filtros</summary>
</details>
