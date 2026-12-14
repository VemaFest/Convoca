<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** El informe de inscripciones, en pantalla, PDF y Excel (RF-M8-04, 08 y 09). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create(['nombre_organizacion' => 'Club Alfa']);
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null, 'incluye_informes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['nombre_evento' => 'Retiro', 'costo' => 100, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscribir = fn (string $nombres, int $estado = EstadoInscripcion::CONFIRMADA, float $abono = 0, ?string $identidad = null) => Inquilino::como($this->org, function () use ($nombres, $estado, $abono, $identidad) {
        $inscripcion = Inscripcion::factory()->deEvento($this->evento)
            ->deParticipante(Participante::factory()->deOrganizacion($this->org)->create(['nombres' => $nombres, 'apellidos' => 'Paz', 'identidad' => $identidad]))
            ->create(['id_estado_inscripcion' => $estado, 'monto' => 100]);
        if ($abono > 0) {
            Pago::factory()->deInscripcion($inscripcion)->create(['monto' => $abono]);
        }

        return $inscripcion;
    });
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create(['name' => 'Marta']);
    $this->url = "/informes/inscripciones?evento={$this->evento->id_evento}";
    $this->filas = fn ($respuesta): array => IOFactory::load($respuesta->getFile()->getPathname())->getActiveSheet()->toArray(null, false, false);
});

test('en pantalla muestra datos, estado y saldo, con los filtros', function () {
    ($this->inscribir)('Ana', EstadoInscripcion::CONFIRMADA, 40);
    ($this->inscribir)('Beto', EstadoInscripcion::PENDIENTE, 100);
    $this->actingAs(($this->usuario)(Rol::Organizador));

    $this->get($this->url)->assertOk()->assertSee('Ana Paz')->assertSee('60.00')->assertSee('Parcial')->assertSee('Beto Paz');
    $this->get($this->url.'&pago=Pagado')->assertSee('Beto Paz')->assertDontSee('Ana Paz')->assertSee('pago=Pagado&amp;formato=xlsx', false);
    $this->get($this->url.'&q=Ana')->assertSee('Ana Paz')->assertDontSee('Beto Paz');
    $this->get('/informes/inscripciones')->assertOk()->assertSee('Elegí un evento');
});

test('el Excel lleva encabezado, filtros aplicados y las mismas filas', function () {
    ($this->inscribir)('Ana', EstadoInscripcion::CONFIRMADA, 40, '0601199900001');
    ($this->inscribir)('Beto', EstadoInscripcion::PENDIENTE);
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion));

    $filas = ($this->filas)($this->get($this->url.'&estado='.EstadoInscripcion::CONFIRMADA.'&formato=xlsx')->assertOk());

    expect($filas[0][0])->toBe('Club Alfa')
        ->and($filas[1][0])->toBe('Informe de inscripciones')
        ->and(array_column($filas, 1, 0))->toMatchArray(['Evento' => 'Retiro ('.$this->evento->fecha_inicio->format('d/m/Y').')', 'Estado' => 'Confirmada', 'Por' => 'Marta']);
    $titulos = array_search('Participante', array_column($filas, 0), true);
    expect(array_slice($filas, $titulos + 1))->toHaveCount(1)
        // La identidad conserva el cero y el dinero llega como número.
        ->and($filas[$titulos + 1][1])->toBe('0601199900001')
        ->and((float) $filas[$titulos + 1][8])->toBe(60.0);
});

test('un nombre que parece fórmula llega como texto', function () {
    ($this->inscribir)('=1+1');
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion));

    $hoja = IOFactory::load($this->get($this->url.'&formato=xlsx')->getFile()->getPathname())->getActiveSheet();
    $celdas = [];
    foreach ($hoja->getRowIterator() as $fila) {
        $celda = $hoja->getCell('A'.$fila->getRowIndex());
        if (str_starts_with((string) $celda->getValue(), '=1+1')) {
            $celdas[] = $celda->getDataType();
        }
    }

    expect($celdas)->toBe(['s']);
});

test('el PDF se descarga', function () {
    ($this->inscribir)('Ana');

    $respuesta = $this->actingAs(($this->usuario)(Rol::Organizador))->get($this->url.'&formato=pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($respuesta->getContent())->toStartWith('%PDF');
});

test('sin evento no exporta, y un formato inventado no vale', function () {
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);

    $this->actingAs($admin)->from('/informes/inscripciones')->get('/informes/inscripciones?formato=pdf')->assertRedirect('/informes/inscripciones')->assertSessionHas('error');
    $this->actingAs($admin)->from('/informes/inscripciones')->get($this->url.'&formato=csv')->assertSessionHasErrors('formato');
});

test('por la API: filas en JSON o el archivo', function () {
    ($this->inscribir)('Ana', EstadoInscripcion::CONFIRMADA, 40);
    auth()->forgetGuards();
    $url = '/api/informes/inscripciones';

    Sanctum::actingAs(($this->usuario)(Rol::AdministradorOrganizacion));
    $this->getJson("{$url}?evento={$this->evento->id_evento}")->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.Participante', 'Ana Paz')->assertJsonPath('data.0.Saldo', 60);
    $this->get("{$url}?evento={$this->evento->id_evento}&formato=xlsx")->assertOk()->assertDownload();
    $this->getJson($url)->assertStatus(422);

    Sanctum::actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra));
    $this->getJson("{$url}?evento={$this->evento->id_evento}")->assertNotFound();
});

test('ni otro rol ni otra organización', function () {
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($this->url)->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($this->url.'&formato=xlsx')->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->get($this->url)->assertNotFound();
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->get($this->url.'&formato=xlsx')->assertNotFound();
});
