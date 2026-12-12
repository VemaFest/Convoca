<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * Accesibilidad del marcado y estructura que necesita el JS. Valida el HTML que
 * entrega el servidor: no mide anchos ni orden de tabulación (eso se verifica a
 * mano, ver README).
 */
beforeEach(function () {
    Route::middleware('web')->group(base_path('routes/moldes.php'));
    app('router')->getRoutes()->refreshNameLookups();

    $this->actingAs(User::factory()->create());
});

function documentoDe(string $html): DOMXPath
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();

    return new DOMXPath($dom);
}

/**
 * Páginas con la plantilla de la aplicación, más el login (plantilla mínima).
 *
 * @return array<string, string>
 */
function paginasDeLaInterfaz(): array
{
    return [
        'listado' => '/moldes/listado?per_page=10',
        'formulario' => '/moldes/formulario',
        'inicio' => '/inicio',
    ];
}

test('todas las páginas declaran lang es', function () {
    foreach (paginasDeLaInterfaz() as $ruta) {
        $this->get($ruta)->assertSee('<html lang="es">', false);
    }

    auth()->logout();
    $this->get('/login')->assertSee('<html lang="es">', false);
});

test('cada control tiene su label con for', function () {
    $paginas = paginasDeLaInterfaz();
    $html = [];
    foreach ($paginas as $nombre => $ruta) {
        $html[$nombre] = $this->get($ruta)->getContent();
    }
    auth()->logout();
    $html['login'] = $this->get('/login')->getContent();

    foreach ($html as $nombre => $contenido) {
        $xp = documentoDe($contenido);
        $controles = $xp->query('//input[not(@type="hidden") and not(@type="submit")] | //select | //textarea');

        foreach ($controles as $control) {
            $id = $control->getAttribute('id');
            expect($id)->not->toBe('', "control sin id en $nombre");
            expect($xp->query('//label[@for="'.$id.'"]')->length)->toBe(1, "falta el label de #$id en $nombre");
        }
    }
});

test('la tabla lleva caption sr-only y todos los th con scope col', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    expect($xp->query('//table/caption[contains(concat(" ", normalize-space(@class), " "), " sr-only ")]')->length)->toBe(1);

    $encabezados = $xp->query('//table//th');
    expect($encabezados->length)->toBeGreaterThan(0)->toBeLessThanOrEqual(7);
    foreach ($encabezados as $th) {
        expect($th->getAttribute('scope'))->toBe('col');
    }
});

test('la columna de acciones tiene nombre accesible', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    expect($xp->query('//table//th/span[contains(@class,"sr-only")][normalize-space()="Acciones"]')->length)->toBe(1);
});

test('hay un enlace para saltar al contenido y un destino con ese id', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    $enlace = $xp->query('//a[@href="#contenido"]');
    expect($enlace->length)->toBe(1)->and(trim($enlace->item(0)->textContent))->toBe('Saltar al contenido');
    expect($xp->query('//main[@id="contenido"]')->length)->toBe(1);
});

test('la navegación marca la página actual con aria-current', function () {
    // El enlace del catálogo solo se pinta en local (ver CatalogoMoldesTest).
    app()->detectEnvironment(fn () => 'local');

    $xp = documentoDe($this->get('/moldes/listado')->getContent());
    $enlaceActual = $xp->query('//nav[@aria-label="Principal"]//a[@aria-current="page"]');
    expect($enlaceActual->length)->toBe(1)->and($enlaceActual->item(0)->getAttribute('data-tip'))->toBe('Catálogo de moldes');

    $xp = documentoDe($this->get('/inicio')->getContent());
    $enlaceActual = $xp->query('//nav[@aria-label="Principal"]//a[@aria-current="page"]');
    expect($enlaceActual->length)->toBe(1)->and($enlaceActual->item(0)->getAttribute('data-tip'))->toBe('Panel');
});

test('la paginación marca la página actual y deshabilita Anterior en la primera', function () {
    $xp = documentoDe($this->get('/moldes/listado?per_page=10&page=2')->getContent());

    $actual = $xp->query('//nav[contains(@class,"pagination")]//*[@aria-current="page"]');
    expect($actual->length)->toBe(1)->and(trim($actual->item(0)->textContent))->toBe('2');

    $xp = documentoDe($this->get('/moldes/listado?per_page=10')->getContent());
    expect($xp->query('//nav[contains(@class,"pagination")]//span[@aria-disabled="true"][normalize-space()="Anterior"]')->length)->toBe(1);
});

test('el formulario marca los campos con error con aria-invalid y aria-describedby válidos', function () {
    $this->from('/moldes/formulario')->post('/moldes/formulario', [
        'nombre_evento' => '',
        'fecha_inicio' => '2026-05-10',
        'fecha_fin' => '2026-05-01',
        'cupo' => '0',
    ]);

    $xp = documentoDe($this->get('/moldes/formulario')->getContent());

    $invalidos = $xp->query('//*[@aria-invalid="true"]');
    expect($invalidos->length)->toBe(3); // nombre_evento, fecha_fin, cupo

    foreach ($invalidos as $campo) {
        $describedby = preg_split('/\s+/', trim($campo->getAttribute('aria-describedby')));
        expect($describedby)->not->toBeEmpty();
        foreach ($describedby as $id) {
            expect($xp->query('//*[@id="'.$id.'"]')->length)->toBe(1, "aria-describedby apunta a #$id, que no existe");
        }
        expect($campo->getAttribute('id'))->not->toBe('');
    }

    // Los campos sin error no se marcan.
    expect($xp->query('//input[@id="fecha_inicio"][@aria-invalid]')->length)->toBe(0);
});

test('el resumen de errores es una alerta y cada enlace apunta a un campo que existe', function () {
    $this->from('/moldes/formulario')->post('/moldes/formulario', ['nombre_evento' => '']);

    $xp = documentoDe($this->get('/moldes/formulario')->getContent());

    expect($xp->query('//div[@role="alert"]')->length)->toBe(1);
    $enlaces = $xp->query('//div[@role="alert"]//a');
    expect($enlaces->length)->toBeGreaterThan(0);
    foreach ($enlaces as $enlace) {
        $id = ltrim($enlace->getAttribute('href'), '#');
        expect($xp->query('//*[@id="'.$id.'"]')->length)->toBe(1, "el resumen enlaza a #$id, que no existe");
    }
});

test('el formulario de campos obligatorios lleva required y el asterisco oculto a lectores', function () {
    $xp = documentoDe($this->get('/moldes/formulario')->getContent());

    foreach (['nombre_evento', 'fecha_inicio', 'fecha_fin'] as $id) {
        expect($xp->query('//input[@id="'.$id.'"][@required]')->length)->toBe(1);
        expect($xp->query('//label[@for="'.$id.'"]/span[@aria-hidden="true"]')->length)->toBe(1);
    }
});

/*
 * Estructura que necesita listado-dinamico.js (contrato de isc305).
 */

test('data-list-status está una sola vez, fuera de la región y dentro del padre del formulario', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    $status = $xp->query('//*[@data-list-status]');
    expect($status->length)->toBe(1);
    expect($status->item(0)->getAttribute('aria-live'))->toBe('polite');
    expect(trim($status->item(0)->textContent))->toBe(''); // sin contenido propio

    expect($xp->query('//*[@data-list-region]//*[@data-list-status]')->length)->toBe(0);

    $formulario = $xp->query('//form[@data-list-form]');
    expect($formulario->length)->toBe(1);

    $padre = $formulario->item(0)->parentNode;
    $estaDentro = false;
    for ($nodo = $status->item(0)->parentNode; $nodo !== null; $nodo = $nodo->parentNode) {
        if ($nodo->isSameNode($padre)) {
            $estaDentro = true;
            break;
        }
    }
    expect($estaDentro)->toBeTrue();
});

test('data-region del formulario coincide con el id de la región y el conteo no es el canal de avisos', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    $region = $xp->query('//*[@data-list-region]');
    expect($region->length)->toBe(1);
    expect($xp->query('//form[@data-list-form]')->item(0)->getAttribute('data-region'))
        ->toBe($region->item(0)->getAttribute('id'));

    // El conteo vive dentro de la región, en un elemento distinto del status.
    $conteo = $xp->query('//*[@data-list-region]//div[contains(@class,"list-footer")]/p');
    expect($conteo->length)->toBe(1)->and($conteo->item(0)->hasAttribute('data-list-status'))->toBeFalse();
});

test('el nav de paginación lleva role navigation, que es lo que selecciona el JS', function () {
    $xp = documentoDe($this->get('/moldes/listado?per_page=10')->getContent());

    expect($xp->query('//*[@data-list-region]//nav[@role="navigation"]')->length)->toBe(1);
});

test('el formulario de filtros tiene los controles que pide el contrato', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    expect($xp->query('//form[@data-list-form][@method="get"]//input[@type="search"][@name="q"]')->length)->toBe(1);
    expect($xp->query('//form[@data-list-form]//select')->length)->toBeGreaterThanOrEqual(1);
    expect($xp->query('//form[@data-list-form]//button[@type="submit"]')->length)->toBe(1);
});

/*
 * Clases que gobiernan el comportamiento angosto: existen en el HTML (si faltan,
 * la pantalla se desarma en silencio). Que se vean bien se comprueba a mano.
 */

test('el riel está oculto en pantallas angostas y el menú móvil en las anchas', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    expect($xp->query('//aside[contains(@class,"hidden") and contains(@class,"lg:block")]//nav[@aria-label="Principal"]')->length)->toBe(1);
    expect($xp->query('//details[contains(@class,"lg:hidden")]/summary')->length)->toBe(1);
    expect($xp->query('//details[contains(@class,"lg:hidden")]//nav')->length)->toBe(1);
});

test('las columnas de prioridad 2 y 3 se ocultan por ancho y la tabla va dentro de un contenedor con scroll', function () {
    $xp = documentoDe($this->get('/moldes/listado')->getContent());

    expect($xp->query('//table//th[contains(@class,"hidden") and contains(@class,"md:table-cell")]')->length)->toBe(1);
    expect($xp->query('//table//th[contains(@class,"hidden") and contains(@class,"lg:table-cell")]')->length)->toBe(1);
    expect($xp->query('//td[contains(@class,"hidden") and contains(@class,"md:table-cell")]')->length)->toBeGreaterThan(0);

    $tabla = $xp->query('//table')->item(0);
    expect($tabla->parentNode->getAttribute('class'))->toContain('table-wrap');
});

test('en la paginación solo se muestran los números desde sm', function () {
    $xp = documentoDe($this->get('/moldes/listado?per_page=10&page=2')->getContent());

    expect($xp->query('//nav[contains(@class,"pagination")]/span[contains(@class,"sm:hidden")]')->length)->toBe(1);
    expect($xp->query('//nav[contains(@class,"pagination")]/a[contains(@class,"hidden") and contains(@class,"sm:inline-flex")]')->length)->toBeGreaterThan(0);
});
