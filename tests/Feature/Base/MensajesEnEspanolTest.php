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
    'boolean' => ['boolean', 'quizás', 'El campo campo debe ser verdadero o falso.'],
    'string' => ['string', 123, 'El campo campo debe ser texto.'],
    'integer' => ['integer', 'abc', 'El campo campo debe ser un número entero.'],
    'max de texto' => ['max:3', 'abcd', 'El campo campo no puede pasar de 3 caracteres.'],
]);

test('el nombre del campo se traduce con lang/es', function () {
    $validador = Validator::make(['max_eventos' => 'x'], ['max_eventos' => 'integer']);

    expect($validador->errors()->first('max_eventos'))->toBe('El campo máximo de eventos debe ser un número entero.');
});

test('un error genérico sale en español por la petición real', function () {
    $this->actingAs(User::factory()->superadministrador()->create());

    $this->from(route('planes.index'))->get(route('planes.index', ['page' => 'x']))
        ->assertSessionHasErrors(['page' => 'El campo página debe ser un número entero.']);
});

test('ningún mensaje de validación quedó en inglés', function () {
    $mensajes = collect(__('validation'))->except(['custom', 'attributes'])->flatten();

    expect($mensajes->filter(fn ($m) => str_contains($m, ' must ') || str_contains($m, ' field ')))->toBeEmpty();
});

/*
 * El adjetivo concuerda con «campo», no con el atributo. Antes los mensajes eran «:Attribute es obligatorio» y
 * con un atributo femenino salía «La contraseña es obligatorio». Regenerar este archivo de idioma desde una
 * plantilla («:Attribute es obligatorio») o ponerle artículo a los atributos devolvería el error en silencio,
 * y como el arreglo `attributes` crece con cada entidad, se prueba con atributos de ambos géneros y con uno sin
 * traducción (que sale con su nombre técnico).
 */
test('el adjetivo concuerda con «campo»: el género del atributo no importa', function (string $regla, mixed $valor, string $campo, string $esperado, array $otros = []) {
    $validador = Validator::make([$campo => $valor] + $otros, [$campo => $regla]);

    expect($validador->errors()->first($campo))->toBe($esperado);
})->with([
    'obligatorio, atributo femenino' => ['required', '', 'password', 'El campo contraseña es obligatorio.'],
    'obligatorio, atributo masculino' => ['required', '', 'nombre_plan', 'El campo nombre del plan es obligatorio.'],
    'obligatorio, atributo femenino de otra entidad' => ['required', null, 'id_modalidad', 'El campo modalidad de cobro es obligatorio.'],
    'obligatorio condicionado, femenino' => ['required_if:rol,x', '', 'fecha_vencimiento', 'El campo fecha de vencimiento es obligatorio cuando rol es x.', ['rol' => 'x']],
    'no válido, femenino' => ['in:a,b', 'z', 'id_modalidad', 'El valor elegido para el campo modalidad de cobro no es válido.'],
    'formato no válido, masculino' => ['regex:/^a$/', 'z', 'correo_contacto', 'El formato del campo correo de contacto no es válido.'],
    'fecha no válida, femenino' => ['date', 'ayer', 'fecha_vencimiento', 'El campo fecha de vencimiento debe ser una fecha válida.'],
]);

test('ningún atributo traducido lleva artículo: el mensaje ya dice «el campo»', function () {
    $conArticulo = collect(__('validation.attributes'))->filter(fn ($n) => preg_match('/^(el|la|los|las|un|una) /i', $n));

    expect($conArticulo->all())->toBe([]);
});

test('ningún mensaje genérico empieza con :Attribute: el sujeto lo pone «El campo»', function () {
    $mensajes = collect(__('validation'))->except(['custom', 'attributes'])->flatten();

    expect($mensajes->filter(fn ($m) => str_starts_with($m, ':Attribute'))->all())->toBe([]);
});
