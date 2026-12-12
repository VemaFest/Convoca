{{-- Aviso permanente: el Superadministrador está actuando dentro de una organización. Visible en todas las pantallas. --}}
@php($actuandoComo = App\Support\Inquilino::actuandoComo())
{{-- Vive en el layout y no en una vista: si no, se pierde al navegar a otra sección. --}}
@if ($actuandoComo)
    <div class="alert alert-warning sticky top-0 z-40 flex flex-wrap items-center justify-between gap-3 rounded-none" role="status" data-actuando-como>
        <p>
            <strong>Estás actuando como «{{ $actuandoComo->nombre_organizacion }}».</strong>
            Todo lo que veas y cambies es de esa organización.
        </p>
        <form method="POST" action="{{ route('inquilino.salir') }}">
            @csrf
            <button type="submit" class="btn btn-secondary">Salir de esta organización</button>
        </form>
    </div>
@endif
