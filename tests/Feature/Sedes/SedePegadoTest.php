<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * El campo de pegado del formulario de sede: parte en el servidor unas coordenadas o un enlace de Google Maps.
 * Es un auxiliar de entrada, no una columna. Lo escrito a mano manda sobre lo pegado.
 */
const AVISO_CORTO = 'Ese es el enlace corto del botón Compartir y no trae las coordenadas. En Google Maps, hacé clic derecho sobre el lugar y copiá las coordenadas que aparecen arriba del menú.';

const AVISO_SIN_COORDENADAS = 'No encontré coordenadas en ese texto. En Google Maps, hacé clic derecho sobre el lugar y copiá las coordenadas que aparecen arriba del menú.';

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $this->org = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->sede = Sede::factory()->deOrganizacion($this->org)->conCoordenadas()->create(['nombre_sede' => 'Salón central']);
    $this->actingAs($this->admin);
});

function coordenadasDe(string $nombre): array
{
    $fila = DB::table('sedes')->where('nombre_sede', $nombre)->first();

    return [$fila?->latitud, $fila?->longitud];
}

/** Lo que envía el formulario sin JavaScript: los dos campos como se dibujaron, más lo pegado. */
function formularioDeSede(string $pegado, string $latitud = '', string $longitud = '', string $nombre = 'Auditorio'): array
{
    return ['nombre_sede' => $nombre, 'direccion' => '', 'coordenadas_pegadas' => $pegado, 'latitud' => $latitud, 'longitud' => $longitud];
}

test('el formulario trae el campo de pegado', function () {
    $this->get(route('sedes.create'))->assertOk()
        ->assertSee('Pegá las coordenadas o el enlace de Google Maps')
        ->assertSee('name="coordenadas_pegadas"', false)
        ->assertSee('En Honduras es negativa.');
});

test('al crear, el servidor parte lo pegado en latitud y longitud', function (string $pegado) {
    $this->post(route('sedes.store'), formularioDeSede($pegado))->assertSessionHasNoErrors()->assertRedirect(route('sedes.index'));

    expect(coordenadasDe('Auditorio'))->toBe(['14.081800', '-87.206800']);
})->with([
    '14.0818, -87.2068',
    'https://www.google.com/maps/place/Parque/@14.1,-87.3,17z/data=!8m2!3d14.0818!4d-87.2068',
]);

test('lo que no se entiende se rechaza con un mensaje que dice qué hacer, y no guarda nada', function (string $pegado, string $mensaje) {
    $this->post(route('sedes.store'), formularioDeSede($pegado))->assertSessionHasErrors(['coordenadas_pegadas' => $mensaje]);

    expect(coordenadasDe('Auditorio'))->toBe([null, null]);
    expect(DB::table('sedes')->count())->toBe(1);
})->with([
    'enlace corto' => ['https://maps.app.goo.gl/AbC123', AVISO_CORTO],
    'enlace corto viejo' => ['https://goo.gl/maps/AbC123', AVISO_CORTO],
    'otro texto' => ['Parque Central', AVISO_SIN_COORDENADAS],
]);

test('las reglas de rango se aplican a lo pegado', function () {
    $this->post(route('sedes.store'), formularioDeSede('95.5, -87.2'))->assertSessionHasErrors(['latitud' => 'La latitud va entre -90 y 90.']);
});

test('al crear, lo escrito a mano manda sobre lo pegado', function (string $pegado) {
    $this->post(route('sedes.store'), formularioDeSede($pegado, '15.5', '-88.5'))->assertSessionHasNoErrors();

    expect(coordenadasDe('Auditorio'))->toBe(['15.500000', '-88.500000']);
})->with(['14.0818, -87.2068', 'https://maps.app.goo.gl/AbC123']);

test('una sola coordenada a mano no se completa con lo pegado', function () {
    $this->post(route('sedes.store'), formularioDeSede('14.0818, -87.2068', '15.5'))->assertSessionHasErrors('longitud');
});

test('al editar sin tocar los campos, lo pegado reemplaza las coordenadas guardadas', function () {
    $this->put(route('sedes.update', $this->sede), formularioDeSede('15.1234, -88.4321', '14.081700', '-87.206800', 'Salón central'))->assertSessionHasNoErrors();

    expect(coordenadasDe('Salón central'))->toBe(['15.123400', '-88.432100']);
});

test('al editar, lo escrito a mano manda sobre lo pegado', function () {
    $this->put(route('sedes.update', $this->sede), formularioDeSede('15.1234, -88.4321', '13.9', '-87.206800', 'Salón central'))->assertSessionHasNoErrors();

    expect(coordenadasDe('Salón central'))->toBe(['13.900000', '-87.206800']);
});

test('al volver con errores, los campos reflejan lo enviado y no lo que se sacó de lo pegado', function () {
    $this->from(route('sedes.create'))->post(route('sedes.store'), formularioDeSede('14.0818, -87.2068', '', '', 'Salón central'))
        ->assertSessionHasErrors('nombre_sede');

    // Vacíos como se enviaron: en el reintento lo pegado se vuelve a partir, también si se cambia.
    expect(session()->getOldInput('latitud'))->toBeNull()
        ->and(session()->getOldInput('coordenadas_pegadas'))->toBe('14.0818, -87.2068');
});

test('la API no tiene el auxiliar: el campo se ignora', function () {
    Sanctum::actingAs($this->admin);
    $this->postJson('/api/sedes', ['nombre_sede' => 'Por API', 'coordenadas_pegadas' => '14.0818, -87.2068'])->assertCreated()->assertJsonPath('data.latitud', null);
});

// El mapa lo dibuja el JavaScript; acá se comprueba lo que el servidor le deja para engancharse, en la página y en el diálogo.
test('el formulario ofrece elegir en el mapa solo con JavaScript, sin enviar el formulario', function (array $cabeceras) {
    $html = $this->get('/sedes/create', $cabeceras)->assertOk()->getContent();

    expect($html)->toContain('class="field-wide noscript:hidden" data-mapa-zona')
        ->toContain('<button type="button" class="btn btn-secondary" data-mapa-abrir aria-expanded="false">')
        ->toContain('data-mapa-panel hidden')
        ->toContain('data-mapa-lienzo');
})->with(['página' => [[]], 'diálogo' => [['X-Dialogo' => '/sedes/create', 'X-Requested-With' => 'XMLHttpRequest']]]);
