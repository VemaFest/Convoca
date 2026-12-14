<?php

use Illuminate\Support\Facades\Process;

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

/** Los archivos que git versiona, con su contenido. */
function versionados(): array
{
    $salida = Process::path(base_path())->run('git ls-files -z')->throw()->output();

    return array_values(array_filter(explode("\0", $salida)));
}

it('no se versiona ningún .env ni archivo subido por una persona', function () {
    $sobran = array_filter(versionados(), fn (string $ruta) => preg_match('#(^|/)\.env$|(^|/)\.env\.(?!example)|^storage/.+(?<!\.gitignore)$#', $ruta) === 1);

    expect(array_values($sobran))->toBe([]);
});

it('ningún archivo versionado trae una clave, una contraseña de correo ni rutas de una máquina', function () {
    // La APP_KEY de phpunit.xml es solo para pruebas (README, «Pruebas»).
    $con = array_filter(versionados(), fn (string $ruta) => ! in_array($ruta, ['phpunit.xml', 'composer.lock', 'package-lock.json', 'tests/Feature/Base/RepositorioSinSecretosTest.php'], true)
        && is_file(base_path($ruta))
        && preg_match('#APP_KEY=base64:|MAIL_PASSWORD=(?!null\b)[A-Za-z0-9]|[A-Za-z]:\\\\Users\\\\[A-Za-z]#', file_get_contents(base_path($ruta))) === 1);

    expect(array_values($con))->toBe([]);
});
