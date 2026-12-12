<?php

use Illuminate\Support\Facades\Storage;

/**
 * El logo es el primer archivo subido del proyecto (RD-14): vive en el disco
 * `public`, accesible por la web, y no entra al repositorio.
 */
test('el disco public sirve las URLs desde /storage', function () {
    expect(Storage::disk('public')->url('logos/ejemplo.png'))->toBe(config('app.url').'/storage/logos/ejemplo.png');
});

test('el disco por omisión del ejemplo de entorno es public', function () {
    $ejemplo = file_get_contents(base_path('.env.example'));

    expect($ejemplo)->toMatch('/^FILESYSTEM_DISK=public$/m');
});

test('los archivos subidos no entran al repositorio', function () {
    exec('git check-ignore -q storage/app/public/logos/ejemplo.png', $salida, $codigo);
    expect($codigo)->toBe(0);

    exec('git check-ignore -q public/storage', $salida, $codigo);
    expect($codigo)->toBe(0);

    // El directorio sí se conserva, vacío, por su .gitignore.
    exec('git ls-files storage/app/public/.gitignore', $archivos);
    expect($archivos)->toBe(['storage/app/public/.gitignore']);
});
