{{-- El formulario, UNA vez: lo dibujan igual la página y el diálogo. Recibe $accion, $metodo, $cancelar, $boton, $tarea y $equipo. --}}
<form method="POST" action="{{ $accion }}" novalidate>
    @csrf
    @if ($metodo !== 'POST')
        @method($metodo)
    @endif

    <div class="field-grid">
        <x-ui.field name="titulo" label="Título" required class="field-wide">
            <input id="titulo" name="titulo" type="text" class="input" maxlength="150" required value="{{ old('titulo', $tarea->titulo) }}"
                   @error('titulo') aria-invalid="true" aria-describedby="titulo-error" @enderror>
        </x-ui.field>

        <x-ui.field name="id_miembro" label="Responsable" :help="count($equipo) > 0 ? 'Solo el equipo de este comité.' : 'El comité todavía no tiene equipo: sumá personas para poder asignar.'">
            <select id="id_miembro" name="id_miembro" class="select" aria-describedby="id_miembro-ayuda @error('id_miembro') id_miembro-error @enderror"
                    @error('id_miembro') aria-invalid="true" @enderror>
                <option value="">Sin asignar</option>
                @foreach ($equipo as $id => $nombre)
                    <option value="{{ $id }}" @selected((string) old('id_miembro', $tarea->id_miembro) === (string) $id)>{{ $nombre }}</option>
                @endforeach
            </select>
        </x-ui.field>

        <x-ui.field name="fecha_limite" label="Fecha límite">
            <input id="fecha_limite" name="fecha_limite" type="date" class="input" value="{{ old('fecha_limite', $tarea->fecha_limite?->format('Y-m-d')) }}"
                   @error('fecha_limite') aria-invalid="true" aria-describedby="fecha_limite-error" @enderror>
        </x-ui.field>

        <x-ui.field name="descripcion" label="Descripción" class="field-wide">
            <textarea id="descripcion" name="descripcion" class="input" rows="4" maxlength="2000"
                      @error('descripcion') aria-invalid="true" aria-describedby="descripcion-error" @enderror>{{ old('descripcion', $tarea->descripcion) }}</textarea>
        </x-ui.field>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
        <a href="{{ $cancelar }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-primary">{{ $boton }}</button>
    </div>
</form>
