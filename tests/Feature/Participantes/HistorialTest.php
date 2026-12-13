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
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->registro = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->ana = Participante::factory()->deOrganizacion($org)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $inscribir = function (string $nombre, string $inicio, int $estado, float $monto, ?Participante $quien = null) use ($org): Inscripcion {
        $evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)
            ->create(['nombre_evento' => $nombre, 'fecha_inicio' => $inicio, 'fecha_fin' => $inicio]);
        $inscripcion = Inscripcion::factory()->deEvento($evento)->deParticipante($quien ?? $this->ana)->enEstado($estado)->create();
        DB::table('inscripciones')->where('id_inscripcion', $inscripcion->getKey())->update(['monto' => $monto]);

        return $inscripcion;
    };
    $this->retiro = $inscribir('Retiro', '2027-02-01 08:00', EstadoInscripcion::CONFIRMADA, 100);
    $this->congreso = $inscribir('Congreso', '2027-05-01 08:00', EstadoInscripcion::PENDIENTE, 0);
    $this->taller = $inscribir('Taller 100%', '2027-03-01 08:00', EstadoInscripcion::CANCELADA, 0);
    $inscribir('De otra persona', '2027-04-01 08:00', EstadoInscripcion::PENDIENTE, 0, Participante::factory()->deOrganizacion($org)->create());
    Pago::factory()->deInscripcion($this->retiro)->create(['monto' => 40]);
    $this->actingAs($this->organizador);
    $this->url = route('participantes.historial', $this->ana);
    $this->eventos = fn (string $consulta = '') => $this->get($this->url.$consulta)->assertOk()->viewData('inscripciones')->map(fn (Inscripcion $i) => $i->evento->nombre_evento)->all();
});

it('muestra solo sus eventos, el más reciente primero, con estado y saldo', function () {
    expect(($this->eventos)())->toBe(['Congreso', 'Taller 100%', 'Retiro']);

    assertEnLista($this->get($this->url), 'Parcial', 'L 60.00', 'Sin costo', 'Cancelada');
});

it('ordena por fecha del evento y desempata por el id', function () {
    DB::enableQueryLog();
    ($this->eventos)();

    expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `e`.`fecha_inicio` desc, `inscripciones`.`id_inscripcion` desc');
});

it('busca por evento, tomando los comodines al pie de la letra, y filtra por estado', function (string $consulta, array $esperado) {
    expect(($this->eventos)($consulta))->toBe($esperado);
})->with([
    'nombre' => ['?q=retiro', ['Retiro']],
    'comodín literal' => ['?q=%25', ['Taller 100%']],
    'cero' => ['?q=0', ['Taller 100%']],
    'estado' => ['?estado=4', ['Taller 100%']],
    'sin salirse del participante' => ['?q=otra', []],
]);

it('pagina en el servidor y conserva los filtros', function () {
    $pagina = $this->get($this->url.'?estado=1&per_page=15')->viewData('inscripciones');

    expect($pagina->total())->toBe(1)->and($pagina->url(2))->toContain('estado=1')->toContain('per_page=15');
});

it('un evento en la papelera no aparece', function () {
    $this->congreso->evento->delete();

    expect(($this->eventos)())->toBe(['Taller 100%', 'Retiro']);
});

it('la petición AJAX devuelve solo la tabla, y un filtro inválido da 422', function () {
    $this->get($this->url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Retiro')->assertDontSee('data-list-form', false);
    $this->get($this->url.'?estado=x', ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
});

it('el Registro de entrada no lo ve, ni se le ofrece el enlace', function () {
    $this->get(route('participantes.show', $this->ana))->assertOk()->assertSee($this->url, false);

    $this->actingAs($this->registro);
    $this->get($this->url)->assertForbidden();
});

it('el participante de otra organización es 404, en la web y en la API', function () {
    $this->actingAs(User::whereNull('id_organizacion')->first());
    $ajeno = Participante::factory()->deOrganizacion(Organizacion::factory()->create())->create();
    $this->actingAs($this->organizador);

    $this->get(route('participantes.historial', $ajeno))->assertNotFound();

    Sanctum::actingAs($this->organizador);
    $this->getJson(route('api.participantes.historial', $ajeno))->assertNotFound();
});

it('la API entrega el evento, el estado y el saldo, sin auditoría ni token', function () {
    Sanctum::actingAs($this->organizador);

    $datos = $this->getJson(route('api.participantes.historial', $this->ana).'?q=Retiro')->assertOk()->json('data');

    expect($datos)->toHaveCount(1)
        ->and($datos[0])->toMatchArray(['evento' => 'Retiro', 'fecha_inicio' => '2027-02-01 08:00', 'saldo' => '60.00', 'estado_pago' => 'Parcial'])
        ->not->toHaveKeys(['codigo_qr', 'created_by']);

    Sanctum::actingAs($this->registro);
    $this->getJson(route('api.participantes.historial', $this->ana))->assertForbidden();
});
