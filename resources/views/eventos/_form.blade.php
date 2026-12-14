{{-- Campos del evento, compartidos por create y edit. Molde F1. --}}
@php
    // `datetime-local` pide «AAAA-MM-DDTHH:MM»; lo que vuelve de una validación trae espacio.
    $paraCampo = fn (string $campo) => str_replace(' ', 'T', (string) old($campo, $evento->{$campo}?->format('Y-m-d H:i')));
@endphp

{{-- Ancla del resumen de errores para el límite del plan (RN-08), que no es de ningún campo. --}}
<div id="plan">
    @if ($errors->has('plan') || ($avisoDelPlan ?? null) !== null)
        <div class="alert alert-warning mb-4"><p>{{ $errors->first('plan') ?: $avisoDelPlan }}</p></div>
    @endif
</div>

<div class="field-grid">
    <h2 class="section-title field-wide mb-0">Qué es</h2>

    <x-ui.field name="nombre_evento" label="Nombre" required class="field-wide">
        <input id="nombre_evento" name="nombre_evento" type="text" class="input" maxlength="150" required
               value="{{ old('nombre_evento', $evento->nombre_evento) }}"
               @error('nombre_evento') aria-invalid="true" aria-describedby="nombre_evento-error" @enderror>
    </x-ui.field>

    <x-ui.field name="descripcion" label="Descripción" class="field-wide">
        <textarea id="descripcion" name="descripcion" class="textarea" rows="4" maxlength="5000"
                  @error('descripcion') aria-invalid="true" aria-describedby="descripcion-error" @enderror>{{ old('descripcion', $evento->descripcion) }}</textarea>
    </x-ui.field>

    <x-ui.field name="id_tipo_evento" label="Tipo de evento" required>
        <select id="id_tipo_evento" name="id_tipo_evento" class="select" required
                @error('id_tipo_evento') aria-invalid="true" aria-describedby="id_tipo_evento-error" @enderror>
            <option value="">Elegí un tipo</option>
            @foreach ($tipos as $id => $nombre)
                <option value="{{ $id }}" @selected((string) old('id_tipo_evento', $evento->id_tipo_evento ?? ($tipos->count() === 1 ? $id : null)) === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
        @if ($tipos->isEmpty())
            <p class="help">Todavía no hay tipos de evento. <a href="{{ route('tipos-evento.create') }}">Creá el primero</a>.</p>
        @endif
    </x-ui.field>

    <h2 class="section-title field-wide mb-0 mt-2">Cuándo y dónde</h2>

    <x-ui.field name="fecha_inicio" label="Inicio" required class="field-row">
        <input id="fecha_inicio" name="fecha_inicio" type="datetime-local" class="input" required
               value="{{ $paraCampo('fecha_inicio') }}"
               @error('fecha_inicio') aria-invalid="true" aria-describedby="fecha_inicio-error" @enderror>
    </x-ui.field>

    <x-ui.field name="fecha_fin" label="Fin" required>
        <input id="fecha_fin" name="fecha_fin" type="datetime-local" class="input" required
               value="{{ $paraCampo('fecha_fin') }}"
               @error('fecha_fin') aria-invalid="true" aria-describedby="fecha_fin-error" @enderror>
    </x-ui.field>

    <x-ui.field name="id_sede" label="Sede" class="field-wide">
        <select id="id_sede" name="id_sede" class="select"
                @error('id_sede') aria-invalid="true" aria-describedby="id_sede-error" @enderror>
            <option value="">Sin definir todavía</option>
            @foreach ($sedes as $id => $nombre)
                <option value="{{ $id }}" @selected((string) old('id_sede', $evento->id_sede) === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
        @if ($sedes->isEmpty())
            <p class="help">Todavía no hay sedes. Podés dejarlo así o <a href="{{ route('sedes.create') }}">crear una</a>.</p>
        @endif
    </x-ui.field>

    <h2 class="section-title field-wide mb-0 mt-2">Inscripciones</h2>

    <x-ui.field name="cupo" label="Cupo" class="field-row" help="Personas. Vacío: sin límite.">
        <input id="cupo" name="cupo" type="number" class="input" min="1" step="1" inputmode="numeric"
               value="{{ old('cupo', $evento->cupo) }}"
               aria-describedby="cupo-ayuda @error('cupo') cupo-error @enderror"
               @error('cupo') aria-invalid="true" @enderror>
    </x-ui.field>

    <x-ui.field name="costo" label="Costo" required help="En lempiras. 0 si es gratuito.">
        <div class="input-group">
            <span class="addon" aria-hidden="true">L</span>
            <input id="costo" name="costo" type="text" class="input min-w-0" inputmode="decimal" required
                   value="{{ old('costo', $evento->costo) }}"
                   aria-describedby="costo-ayuda @error('costo') costo-error @enderror"
                   @error('costo') aria-invalid="true" @enderror>
        </div>
    </x-ui.field>

    <h2 class="section-title field-wide mb-0 mt-2">Imagen</h2>

    <div class="field-row field-wide flex items-start gap-4">
        @if ($evento->logo_path)
            <x-ui.org-logo :path="$evento->logo_path" :nombre="$evento->nombre_evento" :size="64" />
        @endif
        <div class="grid flex-1 gap-3">
            <x-ui.field name="logo" :label="$evento->logo_path ? 'Cambiar logo' : 'Logo'" help="PNG, JPG o WebP, hasta 2 MB. Si hay errores, volvé a seleccionar el archivo.">
                <input id="logo" name="logo" type="file" class="input-file" accept="image/png,image/jpeg,image/webp"
                       aria-describedby="logo-ayuda @error('logo') logo-error @enderror"
                       @error('logo') aria-invalid="true" @enderror>
            </x-ui.field>
            @if ($evento->logo_path)
                <div class="flex min-h-control items-center gap-3">
                    <input id="quitar_logo" type="checkbox" name="quitar_logo" value="1" class="checkbox" @checked(old('quitar_logo'))>
                    <label for="quitar_logo" class="text-sm">Quitar logo</label>
                </div>
            @endif
        </div>
    </div>
</div>
