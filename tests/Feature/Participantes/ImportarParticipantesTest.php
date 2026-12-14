<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** Importar participantes desde CSV o Excel, con informe de filas (RF-M2-08). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    $this->org = Organizacion::factory()->create();
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null]);
    $this->usuario = fn (Rol $rol) => User::factory()->deOrganizacion($this->org)->conRol($rol)->create();
    $this->admin = ($this->usuario)(Rol::AdministradorOrganizacion);
    $this->csv = fn (string $texto) => UploadedFile::fake()->createWithContent('lista.csv', $texto);
    $this->importar = fn (UploadedFile $archivo) => $this->actingAs($this->admin)->from('/participantes/importar')->post('/participantes/importar', ['archivo' => $archivo]);
    $this->deLaOrg = fn () => Inquilino::como($this->org, fn () => Participante::query()->orderBy('id_participante')->get());
});

test('entran las filas buenas y las demás se informan con su número y motivo', function () {
    Inquilino::como($this->otra, fn () => Participante::factory()->deOrganizacion($this->otra)->create(['identidad' => '0601200000001']));

    ($this->importar)(($this->csv)(
        "Nombres,Apellidos,Identidad,Correo,Teléfono,Fecha nacimiento,Sexo\n".
        "Ana,Paz,0601200000001,ana@correo.test,9999-0000,31/05/2008,Femenino\n".
        "Beto,Ruiz,0601200000001,,,,M\n".
        "\n".
        "Carla,,,,,,F\n".
        'Dani,Mora,,,,2001-02-03,X'
    ))->assertOk()->assertSee('Entraron <strong>1</strong>', false)->assertSee('se rechazaron <strong>3</strong>', false)
        ->assertSeeInOrder(['Beto Ruiz', 'identidad', 'Carla', 'apellidos', 'Dani Mora']);

    $entraron = ($this->deLaOrg)();
    expect($entraron)->toHaveCount(1)
        ->and($entraron[0]->only('nombres', 'identidad', 'correo_electronico', 'telefono', 'id_sexo'))
        ->toBe(['nombres' => 'Ana', 'identidad' => '0601200000001', 'correo_electronico' => 'ana@correo.test', 'telefono' => '9999-0000', 'id_sexo' => 2])
        ->and($entraron[0]->fecha_nacimiento->format('Y-m-d'))->toBe('2008-05-31');
});

test('el CSV del Excel en español: punto y coma y sin UTF-8', function () {
    ($this->importar)(($this->csv)(mb_convert_encoding("nombres;apellidos;sexo\r\nJosé;Núñez;Masculino\r\n", 'Windows-1252', 'UTF-8')))->assertOk();

    expect(($this->deLaOrg)()->first()->only('nombres', 'apellidos'))->toBe(['nombres' => 'José', 'apellidos' => 'Núñez']);
});

test('desde Excel, con la identidad como número y la fecha como fecha', function () {
    $libro = new Spreadsheet;
    $libro->getActiveSheet()->fromArray([['nombres', 'apellidos', 'sexo', 'identidad', 'fecha_nacimiento'], ['Eva', 'Soto', 'F', 1601200000002, 39599]]);
    $ruta = tempnam(sys_get_temp_dir(), 'imp');
    IOFactory::createWriter($libro, 'Xlsx')->save($ruta);

    ($this->importar)(new UploadedFile($ruta, 'lista.xlsx', test: true))->assertOk();

    $eva = ($this->deLaOrg)()->first();
    expect($eva->identidad)->toBe('1601200000002')
        ->and($eva->fecha_nacimiento->format('Y-m-d'))->toBe('2008-05-31');
});

test('el límite del plan vale fila por fila', function () {
    DB::table('planes')->update(['max_participantes' => 1]);

    ($this->importar)(($this->csv)("nombres,apellidos,sexo\nAna,Paz,F\nBeto,Ruiz,M"))->assertOk()->assertSee('permite hasta 1 participante');

    expect(($this->deLaOrg)())->toHaveCount(1);
});

test('sin las columnas obligatorias, con demasiadas filas o roto, no entra nada', function () {
    ($this->importar)(($this->csv)("nombres,sexo\nAna,F"))->assertRedirect('/participantes/importar')->assertSessionHas('error');
    ($this->importar)(($this->csv)("nombres,apellidos,sexo\n".str_repeat("Ana,Paz,F\n", 1001)))->assertSessionHas('error');
    ($this->importar)(UploadedFile::fake()->createWithContent('lista.xlsx', 'esto no es un libro'))->assertSessionHas('error');
    ($this->importar)(UploadedFile::fake()->createWithContent('lista.pdf', 'x'))->assertSessionHasErrors('archivo');

    expect(($this->deLaOrg)())->toHaveCount(0);
});

test('solo el Administrador', function () {
    $organizador = ($this->usuario)(Rol::Organizador);

    $this->actingAs($organizador)->get('/participantes/importar')->assertForbidden();
    $this->actingAs($organizador)->post('/participantes/importar', ['archivo' => ($this->csv)("nombres,apellidos,sexo\nAna,Paz,F")])->assertForbidden();
    $this->actingAs($organizador)->get('/participantes')->assertDontSee(route('participantes.importar'));
    $this->actingAs($this->admin)->get('/participantes')->assertSee(route('participantes.importar'));
    expect(($this->deLaOrg)())->toHaveCount(0);
});

test('por la API', function () {
    auth()->forgetGuards();
    Sanctum::actingAs($this->admin);

    $this->post('/api/participantes/importar', ['archivo' => ($this->csv)("nombres,apellidos,sexo\nAna,Paz,F\n,Ruiz,M")], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('aceptadas', 1)->assertJsonPath('rechazadas.0.fila', 3);
});
