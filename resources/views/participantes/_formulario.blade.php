{{-- El formulario, UNA vez: lo dibujan igual la página y el diálogo. Recibe $accion, $metodo, $cancelar, $boton, $participante y $sexos. --}}
<form method="POST" action="{{ $accion }}" novalidate>
    @csrf
    @if ($metodo !== 'POST')
        @method($metodo)
    @endif

    @include('participantes._form')

    <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
        <a href="{{ $cancelar }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-primary">{{ $boton }}</button>
    </div>
</form>
