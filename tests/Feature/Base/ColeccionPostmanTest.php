<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * La colección de Postman, corrida entera contra la aplicación: en orden, sobre una base recién sembrada, con sus
 * mismas variables, y cada petición tiene que devolver el código de su primer ejemplo de éxito. Si una ruta, un
 * campo o una regla cambian y la colección no, falla acá.
 *
 * Los demás ejemplos (422, 403, 404…) documentan escenarios con otros datos u otro usuario: no salen de la
 * petición guardada y los cubren las pruebas de API de cada entidad.
 */

/** @return list<array<string, mixed>> Las peticiones en el orden en que Postman las corre. */
function peticionesDeLaColeccion(array $elementos): array
{
    return collect($elementos)->flatMap(fn (array $e) => isset($e['item']) ? peticionesDeLaColeccion($e['item']) : [$e])->values()->all();
}

/** Reemplaza `{{variable}}`; una sin valor es un error de la colección, no una cadena vacía. */
function conVariables(string $texto, array $variables): string
{
    return preg_replace_callback('/{{(\w+)}}/', function (array $m) use ($variables) {
        expect($variables[$m[1]] ?? '')->not->toBe('', "La variable {$m[1]} no tiene valor");

        return (string) $variables[$m[1]];
    }, $texto);
}

/**
 * Los scripts de la colección solo guardan variables. Se entienden esas formas y ninguna otra: un script nuevo
 * que haga algo distinto hace fallar la prueba en vez de ignorarse.
 */
function correrScript(array $peticion, int $codigo, array $cuerpo, array &$variables): void
{
    $aplica = true;

    foreach (Arr::get($peticion, 'event.0.script.exec', []) as $linea) {
        $linea = trim($linea);

        if (preg_match('/^if \(pm\.response\.code === (\d+)\) \{$/', $linea, $m)) {
            $aplica = $codigo === (int) $m[1];
        } elseif ($linea === '}' || $linea === 'const cuerpo = pm.response.json();') {
            continue;
        } elseif (preg_match("/^pm\.collectionVariables\.set\('(\w+)', (?:pm\.response\.json\(\)|cuerpo)\.([\w.]+)\);$/", $linea, $m)) {
            if ($aplica) {
                $variables[$m[1]] = data_get($cuerpo, $m[2]);
            }
        } elseif (preg_match("/^pm\.collectionVariables\.set\('(\w+)', pm\.collectionVariables\.get\('(\w+)'\) \+ '([^']*)'\);$/", $linea, $m)) {
            if ($aplica) {
                $variables[$m[1]] = $variables[$m[2]].$m[3];
            }
        } elseif (preg_match("/^pm\.collectionVariables\.set\('(\w+)', '([^']*)'\);$/", $linea, $m)) {
            if ($aplica) {
                $variables[$m[1]] = $m[2];
            }
        } else {
            throw new LogicException("Línea de script que la prueba no sabe ejecutar: {$linea}");
        }
    }
}

it('cada petición de la colección responde como dice su ejemplo', function () {
    Storage::fake('local');
    $coleccion = json_decode(file_get_contents(base_path('docs/postman/coleccion.json')), true, flags: JSON_THROW_ON_ERROR);
    $variables = array_column($coleccion['variable'], 'value', 'key');
    $variables['password'] = 'clave-de-la-coleccion-1';

    // El sembrado toma la cuenta del Superadministrador del entorno, como pide el README antes de correrla.
    $entorno = ['SEED_ADMIN_USERNAME' => $variables['username'], 'SEED_ADMIN_PASSWORD' => $variables['password']];
    $anterior = Arr::only($_SERVER, array_keys($entorno));
    foreach ($entorno as $clave => $valor) {
        $_SERVER[$clave] = $valor;
    }

    try {
        $this->seed(DatabaseSeeder::class);
    } finally {
        foreach (array_keys($entorno) as $clave) {
            unset($_SERVER[$clave]);
        }
        $_SERVER += $anterior;
    }

    $peticiones = peticionesDeLaColeccion($coleccion['item']);
    $esperado = $obtenido = [];

    foreach ($peticiones as $peticion) {
        $solicitud = $peticion['request'];
        $nombre = $peticion['name'];
        $exito = collect($peticion['response'] ?? [])->first(fn (array $r) => $r['code'] >= 200 && $r['code'] < 300);
        expect($exito)->not->toBeNull("«{$nombre}» no tiene un ejemplo de éxito");

        $url = conVariables(is_array($solicitud['url']) ? $solicitud['url']['raw'] : $solicitud['url'], ['base_url' => '/api'] + $variables);
        $cabeceras = ['Accept' => 'application/json'];
        if (($solicitud['auth']['type'] ?? null) === 'bearer') {
            // El token que declara la petición: casi siempre {{token}}, y otro cuando la corre otra persona.
            $cabeceras['Authorization'] = 'Bearer '.conVariables($solicitud['auth']['bearer'][0]['value'], $variables);
        }

        $modo = $solicitud['body']['mode'] ?? null;
        $datos = match ($modo) {
            'raw' => json_decode(conVariables($solicitud['body']['raw'], $variables), true, flags: JSON_THROW_ON_ERROR),
            // Los archivos van sin adjuntar y las claves desactivadas no se envían, igual que en Postman.
            'formdata' => collect($solicitud['body']['formdata'])
                ->reject(fn (array $campo) => $campo['type'] === 'file' || ($campo['disabled'] ?? false))
                ->mapWithKeys(fn (array $campo) => [$campo['key'] => conVariables($campo['value'], $variables)])
                ->all(),
            null => [],
        };

        // Cada petición llega sola: sin esto el usuario de la anterior seguiría autenticado.
        Auth::forgetGuards();
        $this->flushHeaders();
        // La pausa que pide la colección para el Runner: con el límite de 60 por minuto puesto, como en la realidad.
        $this->travel(1100)->milliseconds();

        // El comprobante de un pago sí va adjunto, con un archivo de mentira: sin él no habría qué pedir después.
        if ($modo === 'formdata' && collect($solicitud['body']['formdata'])->contains('key', 'comprobante')) {
            $datos['comprobante'] = UploadedFile::fake()->create('comprobante.pdf', 5, 'application/pdf');
        }

        if ($modo === 'formdata' && collect($solicitud['body']['formdata'])->contains('key', 'archivo')) {
            $datos['archivo'] = UploadedFile::fake()->createWithContent('participantes.csv', "nombres,apellidos,sexo\nCarla,Importada,F\n");
        }

        $respuesta = $modo === 'formdata'
            ? $this->post($url, $datos, $cabeceras)
            : $this->json($solicitud['method'], $url, $datos, $cabeceras);

        $esperado[$nombre] = $exito['code'];
        $obtenido[$nombre] = $respuesta->getStatusCode();

        // Lo que sigue depende de lo anterior: al primer fallo se para, para que se vea el primero.
        if ($obtenido[$nombre] !== $esperado[$nombre]) {
            expect($obtenido[$nombre])->toBe($esperado[$nombre], "«{$nombre}»: ".$respuesta->getContent());
        }

        correrScript($peticion, $respuesta->getStatusCode(), (array) json_decode((string) $respuesta->getContent(), true), $variables);
    }

    expect($obtenido)->toBe($esperado)->and(count($obtenido))->toBe(count($peticiones));
});
