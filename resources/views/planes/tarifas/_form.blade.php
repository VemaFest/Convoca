{{-- Campos de la tarifa, compartidos por create y edit. Molde F2. --}}
<div class="field-grid">
    @if ($tarifa->exists)
        <div>
            <p class="label">Modalidad de cobro</p>
            <p>{{ $tarifa->modalidad->nombre_modalidad }}</p>
            <p class="help">La modalidad no se cambia: si hace falta otra, agregá una tarifa nueva.</p>
        </div>
    @else
        <x-ui.field name="id_modalidad" label="Modalidad de cobro" required>
            <select id="id_modalidad" name="id_modalidad" class="select" required
                    @error('id_modalidad') aria-invalid="true" aria-describedby="id_modalidad-error" @enderror>
                {{-- Si queda una sola libre, no hay nada que elegir: ya viene puesta. --}}
                @if ($modalidades->count() > 1)
                    <option value="">Elegí una modalidad</option>
                @endif
                @foreach ($modalidades as $modalidad)
                    <option value="{{ $modalidad->id_modalidad }}" @selected((string) old('id_modalidad') === (string) $modalidad->id_modalidad)>{{ $modalidad->nombre_modalidad }}</option>
                @endforeach
            </select>
        </x-ui.field>
    @endif

    <x-ui.field name="precio" label="Precio" help="Vacío = por definir. 0 = gratis.">
        <div class="input-group">
            <span class="addon" aria-hidden="true">L</span>
            <input id="precio" name="precio" type="number" min="0" step="0.01" inputmode="decimal" class="input"
                   value="{{ old('precio', $tarifa->precio) }}"
                   aria-describedby="precio-ayuda @error('precio') precio-error @enderror"
                   @error('precio') aria-invalid="true" @enderror>
        </div>
    </x-ui.field>
</div>
