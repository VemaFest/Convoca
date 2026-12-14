@props(['sede'])
{{-- Mapa incrustado de OpenStreetMap (RF-M1-03, RF-M6-02): un iframe, sin dependencias y sin JS propio. El enlace
     queda para quien tenga el iframe bloqueado o quiera abrirlo en su teléfono. Sin coordenadas no dibuja nada. --}}
@if ($sede->urlDelMapa() !== null)
    <div {{ $attributes }}>
        <iframe src="{{ $sede->urlDelMapaIncrustado() }}" title="Mapa de {{ $sede->nombre_sede }}" loading="lazy"
                sandbox="allow-scripts allow-same-origin allow-popups" class="h-64 w-full rounded-lg border border-border"></iframe>
        <p class="mt-1"><a href="{{ $sede->urlDelMapa() }}" class="btn-link" target="_blank" rel="noopener">Ver en el mapa<span class="sr-only"> (se abre en otra pestaña)</span></a></p>
    </div>
@endif
