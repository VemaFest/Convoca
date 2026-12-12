<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * Renderiza una plantilla. `$errors` se comparte como lo hace el middleware de la sesión en una petición real.
 */
function renderizar(string $plantilla, array $datos = []): string
{
    view()->share('errors', $datos['errors'] ?? new ViewErrorBag);

    return Blade::render($plantilla);
}

test('el campo cablea etiqueta, ayuda y error con el id del control', function () {
    $errores = (new ViewErrorBag)->put('default', new MessageBag(['cupo' => ['Debe ser mayor que cero.']]));

    $html = renderizar(
        '<x-ui.field name="cupo" label="Cupo" help="Vacío = sin límite." required><input id="cupo"></x-ui.field>',
        ['errors' => $errores],
    );

    expect($html)
        ->toContain('<label for="cupo" class="label">')
        ->toContain('aria-hidden="true">*</span>')
        ->toContain('id="cupo-ayuda"')
        ->toContain('id="cupo-error"')
        ->toContain('Debe ser mayor que cero.');
});

test('el campo sin ayuda ni error ni obligatoriedad no pinta nada de eso', function () {
    $html = renderizar('<x-ui.field name="nota" label="Nota"><input id="nota"></x-ui.field>');

    expect($html)->not->toContain('nota-ayuda')->not->toContain('nota-error')->not->toContain('*');
});

test('el badge escribe la clase del tono completa y usa neutral por omisión', function () {
    expect(renderizar('<x-ui.badge tono="success">Pagado</x-ui.badge>'))->toContain('badge badge-success');
    expect(renderizar('<x-ui.badge tono="danger">Cancelada</x-ui.badge>'))->toContain('badge-danger');
    expect(renderizar('<x-ui.badge>Borrador</x-ui.badge>'))->toContain('badge-neutral');
    expect(renderizar('<x-ui.badge tono="inventado">X</x-ui.badge>'))->toContain('badge-neutral');
});

test('el logo sin imagen muestra iniciales y deja el nombre para lectores de pantalla', function () {
    $html = renderizar('<x-ui.org-logo nombre="Casa de Oración" :size="64" />');

    expect($html)
        ->toContain('org-logo-fallback')
        ->toContain('h-16 w-16')
        ->toContain('>CD<')
        ->toContain('<span class="sr-only">Casa de Oración</span>');
});

test('el logo con imagen usa el texto alternativo y no el respaldo', function () {
    $html = renderizar('<x-ui.org-logo path="logos/a.png" nombre="Casa" />');

    expect($html)->toContain('alt="Logo de Casa"')->not->toContain('org-logo-fallback');
});

test('el flash pinta cada mensaje de sesión con su tono y su rol', function () {
    session(['ok' => 'Guardado.', 'error' => 'Falló.', 'aviso' => 'Ojo.']);

    $html = renderizar('<x-ui.flash />');

    expect($html)
        ->toContain('alert-success')->toContain('role="status"')
        ->toContain('alert-danger')->toContain('role="alert"')
        ->toContain('alert-warning')
        ->toContain('Guardado.')->toContain('Falló.')->toContain('Ojo.');
});

test('el flash no pinta nada sin mensajes', function () {
    expect(trim(renderizar('<x-ui.flash />')))->toBe('');
});

test('el resumen de errores cuenta campos y enlaza a cada uno', function () {
    $errores = (new ViewErrorBag)->put('default', new MessageBag([
        'nombre' => ['El nombre es obligatorio.'],
        'cupo' => ['Debe ser mayor que cero.'],
    ]));

    $html = renderizar('<x-ui.error-summary />', ['errors' => $errores]);

    expect($html)
        ->toContain('role="alert"')
        ->toContain('Revisá 2 campos')
        ->toContain('href="#nombre"')
        ->toContain('href="#cupo"');
});

test('el resumen de errores no aparece sin errores', function () {
    expect(trim(renderizar('<x-ui.error-summary />', ['errors' => new ViewErrorBag])))->toBe('');
});
