@props(['titulo', 'leyenda' => true])
{{-- Fragmento de un formulario dentro del diálogo (ver App\Support\Dialogo y docs/diseno.md). El JS lo mete en un <dialog>. --}}
<div data-dialogo-contenido>
    <h2 id="dialogo-titulo" class="text-xl font-bold">{{ $titulo }}</h2>
    @if ($leyenda)
        <p class="mb-5 mt-1 text-meta text-ink-muted">Los campos con <span class="text-danger-fg" aria-hidden="true">*</span> son obligatorios.</p>
    @endif

    <x-ui.error-summary />

    {{ $slot }}
</div>
