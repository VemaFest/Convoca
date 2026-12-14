<p class="mt-2">Usalo si el gafete se perdió o el enlace llegó a quien no debía. El gafete y el enlace de consulta anteriores <strong>dejan de funcionar en el acto</strong> y no se pueden recuperar.</p>
<form method="POST" action="{{ route('inscripciones.regenerar-qr', $inscripcion) }}" class="mt-6 flex flex-wrap items-center justify-end gap-3">
    @csrf
    <a href="{{ route('inscripciones.show', $inscripcion) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
    <button type="submit" class="btn btn-danger">Regenerar el código</button>
</form>
