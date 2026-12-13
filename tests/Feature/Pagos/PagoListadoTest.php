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
use Database\Factories\InscripcionFactory;
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    InscripcionFactory::asegurarEstado(EstadoInscripcion::CONFIRMADA);
    PagoFactory::asegurarMetodo(1);
    PagoFactory::asegurarMetodo(2);
    $org = Organizacion::factory()->create();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create();
    $crear = fn () => Inscripcion::factory()->deEvento($evento)
        ->deParticipante(Participante::factory()->deOrganizacion($org)->create())->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    $this->inscripcion = $crear();
    $otra = $crear();
    DB::table('inscripciones')->update(['monto' => 500]);
    $pago = fn (Inscripcion $i, string $ref, string $fecha, int $metodo) => Pago::factory()->deInscripcion($i)
        ->create(['referencia' => $ref, 'fecha_pago' => $fecha, 'id_metodo_pago' => $metodo, 'monto' => 50]);
    $pago($this->inscripcion, 'TRF-2', '2027-03-02', 2);
    $pago($this->inscripcion, 'CAJA-1', '2027-03-01', 1);
    $pago($this->inscripcion, 'TRF-3', '2027-03-03', 2);
    $pago($otra, 'TRF-AJENO', '2027-03-02', 2);
    $this->actingAs($this->organizador);
    $this->url = route('inscripciones.pagos.index', $this->inscripcion);
    $this->referencias = fn (string $q = '') => $this->get($this->url.$q)->assertOk()->viewData('pagos')->pluck('referencia')->all();
});

it('muestra el saldo de la vista y los pagos de esa inscripción en orden de fecha', function () {
    expect(($this->referencias)())->toBe(['CAJA-1', 'TRF-2', 'TRF-3']);

    $this->get($this->url)->assertSee('Monto L 500.00 · Pagado L 150.00 · Saldo L 350.00')->assertSee('Parcial')->assertDontSee('TRF-AJENO');
});

it('filtra', function (string $consulta, array $esperado) {
    expect(($this->referencias)($consulta))->toBe($esperado);
})->with([
    'referencia' => ['?q=trf', ['TRF-2', 'TRF-3']],
    'método' => ['?metodo=1', ['CAJA-1']],
    'desde' => ['?desde=2027-03-02', ['TRF-2', 'TRF-3']],
    'hasta' => ['?hasta=2027-03-02', ['CAJA-1', 'TRF-2']],
    'sin salirse de la inscripción' => ['?q=AJENO', []],
]);

it('el desempate es el id', function () {
    DB::enableQueryLog();
    ($this->referencias)();

    expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `fecha_pago` asc, `id_pago` asc');
});

it('la petición AJAX devuelve solo la tabla, y un rango al revés da 422', function () {
    $this->get($this->url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('CAJA-1')->assertDontSee('data-list-form', false);
    $this->get($this->url.'?desde=2027-03-02&hasta=2027-03-01', ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
});
