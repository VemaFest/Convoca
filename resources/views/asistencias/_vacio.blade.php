<div class="px-6 py-12 text-center">
    @if (request()->hasAny(['q', 'asistencia']))
        <p class="text-base font-semibold">Nadie coincide con la búsqueda</p>
        <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros. Solo aparecen las inscripciones Confirmadas.</p>
    @else
        <p class="text-base font-semibold">Todavía no hay inscripciones confirmadas</p>
    @endif
</div>
