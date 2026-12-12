{{-- El formulario, UNA vez: lo dibujan igual la página (dentro de su tarjeta) y el diálogo (App\Support\Dialogo).
     Recibe $accion, $metodo ('POST' o 'PUT'), $cancelar (URL) y $boton (texto del botón principal), además de lo que usa `_form`. --}}
<form method="POST" action="{{ $accion }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($metodo !== 'POST')
        @method($metodo)
    @endif

    @include('organizaciones._form')

    <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
        <a href="{{ $cancelar }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-primary">{{ $boton }}</button>
    </div>
</form>
