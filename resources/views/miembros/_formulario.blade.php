{{-- El rol de un miembro, en la página y en el diálogo. Recibe $miembro y $roles. --}}
<form method="POST" action="{{ route('miembros.update', $miembro) }}" novalidate>
    @csrf
    @method('PUT')

    <x-ui.field name="id_rol_comite" label="Rol" required>
        <select id="id_rol_comite" name="id_rol_comite" class="select" required
                @error('id_rol_comite') aria-invalid="true" aria-describedby="id_rol_comite-error" @enderror>
            @foreach ($roles as $id => $nombre)
                <option value="{{ $id }}" @selected((int) old('id_rol_comite', $miembro->id_rol_comite) === $id)>{{ $nombre }}</option>
            @endforeach
        </select>
    </x-ui.field>

    <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-border pt-5">
        <a href="{{ route('comites.show', $miembro->id_comite) }}" class="btn btn-ghost" data-dialogo-cerrar>Cancelar</a>
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
    </div>
</form>
