<?php

use App\Support\CoordenadasPegadas;

test('reconoce el par suelto y los enlaces completos de Google Maps', function (string $texto) {
    expect(CoordenadasPegadas::partir($texto))->toBe(['latitud' => '14.0818', 'longitud' => '-87.2068']);
})->with([
    'par con espacio' => ['14.0818, -87.2068'],
    'par sin espacio' => ['14.0818,-87.2068'],
    'par con espacios alrededor' => ['  14.0818 ,  -87.2068  '],
    'vista /maps/@' => ['https://www.google.com/maps/@14.0818,-87.2068,17z'],
    'consulta ?q=' => ['https://maps.google.com/?q=14.0818,-87.2068'],
    'consulta ?q= codificada' => ['https://www.google.com/maps?q=14.0818%2C+-87.2068'],
    'sin esquema' => ['google.com/maps?q=14.0818,-87.2068'],
    'lugar solo con @' => ['https://www.google.com/maps/place/Parque+Central/@14.0818,-87.2068,17z'],
    'dominio de Honduras' => ['https://www.google.hn/maps/@14.0818,-87.2068,17z'],
    'dominio .com.hn' => ['https://www.google.com.hn/maps/@14.0818,-87.2068,17z'],
]);

/*
 * En un enlace de lugar, `@` es el centro de la vista y `!3d…!4d…` el marcador: pueden estar a cientos de metros.
 * Si alguien simplifica el parseo a leer solo el `@`, esta prueba cae.
 */
test('en un enlace de lugar manda el marcador y no el centro de la vista', function () {
    $enlace = 'https://www.google.com/maps/place/Parque+Central/@14.100000,-87.300000,17z/data=!3m1!4b1!4m6!3m5!8m2!3d14.081800!4d-87.206800!16s';

    expect(CoordenadasPegadas::partir($enlace))->toBe(['latitud' => '14.081800', 'longitud' => '-87.206800']);
});

test('no inventa coordenadas', function (string $texto) {
    expect(CoordenadasPegadas::partir($texto))->toBeNull();
})->with([
    'vacío' => [''],
    'texto' => ['Parque Central'],
    'coma decimal' => ['14,07'],
    'un solo número' => ['14.0818'],
    'lugar sin coordenadas' => ['https://www.google.com/maps/place/Parque'],
    'otro dominio' => ['https://google.evil.com/maps/@14.0818,-87.2068,17z'],
    'otro sitio' => ['https://ejemplo.org/maps/@14.0818,-87.2068,17z'],
]);

test('reconoce los enlaces cortos del botón Compartir', function (string $texto) {
    expect(CoordenadasPegadas::esEnlaceCorto($texto))->toBeTrue()
        ->and(CoordenadasPegadas::partir($texto))->toBeNull();
})->with(['https://maps.app.goo.gl/AbC123xyz', 'maps.app.goo.gl/AbC123xyz', 'https://goo.gl/maps/AbC123', 'goo.gl/maps/AbC123']);

test('un enlace completo no es un enlace corto', function (string $texto) {
    expect(CoordenadasPegadas::esEnlaceCorto($texto))->toBeFalse();
})->with(['https://www.google.com/maps/@14.0818,-87.2068,17z', 'https://goo.gl/otra-cosa']);
