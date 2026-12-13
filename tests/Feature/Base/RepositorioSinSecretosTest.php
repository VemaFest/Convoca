<?php

/**
 * Lo que se versiona no lleva secretos ni rastros de la máquina de quien lo generó. Un ejemplo de Postman copiado
 * de un servidor con `APP_DEBUG=true` trae la traza completa, con las rutas del disco y el usuario del sistema.
 */
it('la colección Postman no guarda trazas de depuración ni rutas de una máquina', function () {
    $coleccion = file_get_contents(base_path('docs/postman/coleccion.json'));

    expect(preg_match_all('/[A-Za-z]:(\\\\+|\/)Users|\/home\/[a-z]|vendor(\\\\+|\/)+laravel|\\\\"trace\\\\"/', $coleccion))->toBe(0);
});

it('la colección Postman no trae contraseñas ni token', function () {
    $variables = collect(json_decode(file_get_contents(base_path('docs/postman/coleccion.json')), true)['variable']);

    expect($variables->whereIn('key', ['token', 'password', 'admin_password'])->pluck('value', 'key')->all())
        ->toBe(['token' => '', 'password' => '', 'admin_password' => '']);
});

it('.env.example no trae valores secretos', function () {
    preg_match_all('/^([A-Z_]*(?:PASSWORD|SECRET|APP_KEY|TOKEN|ACCESS_KEY_ID)[A-Z_]*)=(.+)$/m', file_get_contents(base_path('.env.example')), $con);

    expect(array_values(array_filter($con[2], fn (string $valor) => ! in_array(trim($valor), ['', 'null'], true))))->toBe([]);
});
