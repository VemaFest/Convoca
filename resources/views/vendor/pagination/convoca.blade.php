@php
    // Cambiar de página conserva la búsqueda y los filtros.
    $paginator->withQueryString();
@endphp
@if ($paginator->hasPages())
    {{--
        NO QUITAR role="navigation". Es redundante con el rol implícito de <nav>, pero
        listado-dinamico.js intercepta los enlaces con el selector `nav[role="navigation"] a`,
        y un selector de atributo no ve el rol implícito. Sin este atributo la paginación
        recarga la página completa, sin ningún aviso. Lo cubre PaginacionTest.
    --}}
    <nav class="pagination" role="navigation" aria-label="Paginación">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true">Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
        @endif

        {{-- En móvil (< sm) solo «Anterior · Página X de Y · Siguiente». --}}
        <span class="border-transparent sm:hidden">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="hidden sm:inline-flex" aria-disabled="true">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $pagina => $url)
                    @if ($pagina == $paginator->currentPage())
                        <span class="hidden sm:inline-flex" aria-current="page">{{ $pagina }}</span>
                    @else
                        <a href="{{ $url }}" class="hidden sm:inline-flex" aria-label="Ir a la página {{ $pagina }}">{{ $pagina }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
        @else
            <span aria-disabled="true">Siguiente</span>
        @endif
    </nav>
@endif
