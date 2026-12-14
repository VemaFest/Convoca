<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Queries\EstadisticaQuery;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Las gráficas de los paneles (RF-M8-03), dibujadas por el servidor. */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);
    $this->travelTo('2027-05-10 12:00:00');

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['fecha_inicio' => '2027-06-01 08:00', 'fecha_fin' => '2027-06-01 17:00', 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscribir = fn (string $fecha, int $sexo = 1, ?string $nacio = null, int $estado = EstadoInscripcion::CONFIRMADA) => Inquilino::como($this->org, fn () => Inscripcion::factory()
        ->deEvento($this->evento)->deParticipante(Participante::factory()->deOrganizacion($this->org)->create(['id_sexo' => $sexo, 'fecha_nacimiento' => $nacio]))
        ->create(['fecha_inscripcion' => $fecha, 'id_estado_inscripcion' => $estado]));
    $this->consulta = fn (string $metodo, ...$argumentos) => Inquilino::como($this->org, fn () => app(EstadisticaQuery::class)->{$metodo}(...$argumentos));
});

test('por día, con los días vacíos en cero y sin canceladas', function () {
    ($this->inscribir)('2027-05-01');
    ($this->inscribir)('2027-05-01');
    ($this->inscribir)('2027-05-03', estado: EstadoInscripcion::PENDIENTE);
    ($this->inscribir)('2027-05-02', estado: EstadoInscripcion::CANCELADA);

    expect(($this->consulta)('porDia', $this->evento, Carbon::parse('2027-05-01'), Carbon::parse('2027-05-03')))
        ->toBe(['2027-05-01' => 2, '2027-05-02' => 0, '2027-05-03' => 1]);
});

test('por sexo y por edad a la fecha del evento, sin canceladas ni lista de espera', function () {
    // Cumple 18 justo el día del evento; el otro, un día después.
    ($this->inscribir)('2027-05-01', 1, '2009-06-01');
    ($this->inscribir)('2027-05-01', 2, '2009-06-02');
    ($this->inscribir)('2027-05-01', 2, null);
    ($this->inscribir)('2027-05-01', 2, '1980-01-01', EstadoInscripcion::LISTA_ESPERA);
    ($this->inscribir)('2027-05-01', 2, '1980-01-01', EstadoInscripcion::CANCELADA);

    expect(($this->consulta)('porSexo', $this->evento))->toBe(['Masculino' => 1, 'Femenino' => 2])
        ->and(($this->consulta)('porEdad', $this->evento))->toBe(['12 o menos' => 0, '13 a 17' => 1, '18 a 25' => 1, '26 a 40' => 0, '41 o más' => 0, 'Sin fecha de nacimiento' => 1])
        ->and(($this->consulta)('porEstado', $this->evento))->toBe(['Confirmadas' => 3, 'Pendientes' => 0, 'Lista de espera' => 1]);
});

test('llegan dibujadas, con la cifra escrita y sin estilos en línea', function () {
    // Dos días: con uno solo no hay línea que trazar.
    ($this->inscribir)('2027-05-04');
    ($this->inscribir)('2027-05-05');
    $admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();

    // /inicio dibuja barras por día; el panel de un evento, la línea.
    foreach (['/inicio' => 'class="barra', "/eventos/{$this->evento->id_evento}/dashboard" => '<polyline'] as $ruta => $marca) {
        $html = $this->actingAs($admin)->get($ruta)->assertOk()->assertSee($marca, false)->assertSee('2 inscripciones')->getContent();
        expect($html)->not->toContain(' style="');
    }
});

test('sin inscripciones no hay línea que dibujar', function () {
    $admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();

    $this->actingAs($admin)->get("/eventos/{$this->evento->id_evento}/dashboard")->assertOk()->assertDontSee('<polyline', false)->assertSee('Sin inscripciones');
});
