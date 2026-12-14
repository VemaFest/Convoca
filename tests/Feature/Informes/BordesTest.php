<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\Informes\InformePagos;
use App\Services\Informes\InformeTareas;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/** Bordes de los informes y las gráficas: topes y orden. */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null, 'incluye_informes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['costo' => 100, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscribir = fn (string $fecha) => Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)
        ->deParticipante(Participante::factory()->deOrganizacion($this->org)->create())->create(['fecha_inscripcion' => $fecha, 'monto' => 100]));
});

test('un PDF de más de mil filas se rechaza y el Excel no', function () {
    $inscripcion = ($this->inscribir)('2027-01-01');
    DB::table('pagos')->insert(array_fill(0, 1001, ['id_inscripcion' => $inscripcion->id_inscripcion, 'id_metodo_pago' => 1, 'monto' => 0.01, 'fecha_pago' => '2027-01-02', 'created_by' => 1]));
    $admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();

    $this->actingAs($admin)->from('/informes/pagos')->get('/informes/pagos?formato=pdf')->assertRedirect('/informes/pagos')->assertSessionHas('error');
    $this->actingAs($admin)->get('/informes/pagos?formato=xlsx')->assertOk()->assertDownload();
});

test('un rango al revés no vale', function () {
    $admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();

    $this->actingAs($admin)->from('/informes/pagos')->get('/informes/pagos?desde=2027-03-02&hasta=2027-03-01')->assertSessionHasErrors('hasta');
});

test('pagos por fecha y tareas por comité y fecha límite, con desempate', function () {
    Inquilino::como($this->org, function () {
        expect(app(InformePagos::class)->consulta([])->toSql())->toContain('order by `fecha_pago` asc, `id_pago` asc')
            ->and(app(InformeTareas::class)->consulta(['evento' => $this->evento->id_evento])->toSql())
            ->toContain('order by `id_comite` asc, fecha_limite is null, `fecha_limite` asc, `id_tarea` asc');
    });
});

test('la gráfica de un evento llega como máximo a 90 días atrás de la última inscripción', function () {
    ($this->inscribir)('2027-01-01');
    ($this->inscribir)('2027-06-30');

    $serie = Inquilino::como($this->org, fn () => app(DashboardService::class)->evento(Evento::findOrFail($this->evento->id_evento))['porDia']);

    expect($serie)->toHaveCount(90)
        ->and(array_key_first($serie))->toBe('2027-04-02')
        ->and(array_key_last($serie))->toBe('2027-06-30');
});

test('lo de un evento cancelado no está por cobrar en el panel', function () {
    ($this->inscribir)('2027-01-01');
    $cancelado = Evento::factory()->deOrganizacion($this->org)->create(['costo' => 100, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($cancelado)
        ->deParticipante(Participante::factory()->deOrganizacion($this->org)->create())->create(['monto' => 100]));
    DB::table('eventos')->where('id_evento', $cancelado->id_evento)->update(['id_estado_evento' => EstadoEvento::CANCELADO]);

    $pagos = Inquilino::como($this->org, fn () => app(DashboardService::class)->organizacion(null)['pagos']);

    expect((float) $pagos['por_cobrar'])->toBe(100.0)->and($pagos['con_saldo'])->toBe(1);
});
