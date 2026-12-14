{{-- Un campo de texto del formulario público. Recibe $nombre, $etiqueta y, opcionales: $tipo, $requerido, $maximo,
     $ayuda y $autocompletar. --}}
@php
    $requerido ??= false;
    $ayuda ??= null;
    $descripcion = trim(($ayuda ? "{$nombre}-ayuda " : '').($errors->has($nombre) ? "{$nombre}-error" : ''));
@endphp
<x-ui.field :name="$nombre" :label="$etiqueta" :required="$requerido" :help="$ayuda">
    <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo ?? 'text' }}" class="input" value="{{ old($nombre) }}"
           maxlength="{{ $maximo ?? 100 }}" autocomplete="{{ $autocompletar ?? 'off' }}" @required($requerido)
           @if ($errors->has($nombre)) aria-invalid="true" @endif
           @if ($descripcion !== '') aria-describedby="{{ $descripcion }}" @endif>
</x-ui.field>
