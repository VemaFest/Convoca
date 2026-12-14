<?php

use App\Enums\Rol;
use App\Models\AsistenciaEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** El informe de asistencia (RF-M8-05). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null, 'incluye_informes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['cupo' => null, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create(['name' => 'Marta']);
    $this->url = "/informes/asistencia?evento={$this->evento->id_evento}";
});

test('cincuenta confirmadas y treinta y ocho ingresos: 38 presentes con hora y 12 ausentes', function () {
    Inquilino::como($this->org, function () {
        foreach (range(1, 50) as $i) {
            $inscripcion = Inscripcion::factory()->deEvento($this->evento)->deParticipante(Participante::factory()->deOrganizacion($this->org)->create())
                ->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]);
            if ($i <= 38) {
                AsistenciaEvento::factory()->deInscripcion($inscripcion)->create(['id_registrador' => $this->admin->id]);
            }
        }
        Inscripcion::factory()->deEvento($this->evento)->deParticipante(Participante::factory()->deOrganizacion($this->org)->create(['nombres' => 'Pendiente']))
            ->create(['id_estado_inscripcion' => EstadoInscripcion::PENDIENTE]);
    });
    $this->actingAs($this->admin);

    $filas = IOFactory::load($this->get($this->url.'&formato=xlsx')->assertOk()->getFile()->getPathname())->getActiveSheet()->toArray(null, false, false);
    $datos = collect(array_slice($filas, array_search('Participante', array_column($filas, 0), true) + 1));

    expect($datos)->toHaveCount(50)
        ->and($datos->where(2, 'Presente')->filter(fn ($fila) => filled($fila[3]) && $fila[4] === 'Marta'))->toHaveCount(38)
        ->and($datos->where(2, 'Ausente')->filter(fn ($fila) => blank($fila[3])))->toHaveCount(12);

    $this->get($this->url)->assertOk()->assertSee('de 50')->assertDontSee('Pendiente Paz');
    $this->get($this->url.'&asistencia=Ausente')->assertSee('de 12');
});

test('el evento de otra organización no existe', function () {
    $ajeno = User::factory()->deOrganizacion($this->otra)->conRol(Rol::AdministradorOrganizacion)->create();

    $this->actingAs($ajeno)->get($this->url)->assertNotFound();
});
