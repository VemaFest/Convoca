<?php

use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * RNF-14: la interfaz va en español. Una regla sin mensaje propio en el Form
 * Request tiene que salir en español por el lang/es/validation.php.
 */
test('la aplicación corre en español', function () {
    expect(app()->getLocale())->toBe('es');
});

test('las reglas sin mensaje propio salen en español', function (string $regla, mixed $valor, string $esperado) {
    $validador = Validator::make(['campo' => $valor], ['campo' => $regla]);

    expect($validador->errors()->first('campo'))->toBe($esperado);
})->with([
    'boolean' => ['boolean', 'quizás', 'Campo debe ser verdadero o falso.'],
    'string' => ['string', 123, 'Campo debe ser texto.'],
    'integer' => ['integer', 'abc', 'Campo debe ser un número entero.'],
    'max de texto' => ['max:3', 'abcd', 'Campo no puede pasar de 3 caracteres.'],
]);

test('el nombre del campo se traduce con lang/es', function () {
    $validador = Validator::make(['max_eventos' => 'x'], ['max_eventos' => 'integer']);

    expect($validador->errors()->first('max_eventos'))->toBe('El máximo de eventos debe ser un número entero.');
});

test('un error genérico sale en español por la petición real', function () {
    $this->actingAs(User::factory()->superadministrador()->create());

    $this->from(route('planes.index'))->get(route('planes.index', ['page' => 'x']))
        ->assertSessionHasErrors(['page' => 'La página debe ser un número entero.']);
});

test('ningún mensaje de validación quedó en inglés', function () {
    $mensajes = collect(__('validation'))->except(['custom', 'attributes'])->flatten();

    expect($mensajes->filter(fn ($m) => str_contains($m, ' must ') || str_contains($m, ' field ')))->toBeEmpty();
});
