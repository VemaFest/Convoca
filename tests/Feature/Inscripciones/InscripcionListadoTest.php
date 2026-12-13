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

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->registro = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create(['cupo' => 5]);
    $otroEvento = Evento::factory()->deOrganizacion($org)->create();
    $crear = function (string $nombre, int $estado, string $fecha, float $monto, ?Evento $evento = null) use ($org): Inscripcion {
        // La búsqueda mira también identidad y correo: con los de la fábrica, al azar, «Dani» a veces aparecía en un correo.
        $participante = Participante::factory()->deOrganizacion($org)->create(['nombres' => $nombre, 'apellidos' => 'Prueba',
            'correo_electronico' => strtolower($nombre).'@prueba.test', 'identidad' => str_pad((string) crc32($nombre), 13, '0', STR_PAD_LEFT)]);
        $inscripcion = Inscripcion::factory()->deEvento($evento ?? $this->evento)->deParticipante($participante)->enEstado($estado)->create(['fecha_inscripcion' => $fecha]);
        DB::table('inscripciones')->where('id_inscripcion', $inscripcion->getKey())->update(['monto' => $monto]);

        return $inscripcion;
    };
    $this->ana = $crear('Ana', EstadoInscripcion::CONFIRMADA, '2027-01-02', 100);
    $this->beto = $crear('Beto', EstadoInscripcion::LISTA_ESPERA, '2027-01-01', 0);
    $this->caro = $crear('Caro', EstadoInscripcion::LISTA_ESPERA, '2027-01-03', 100);
    $crear('Dani', EstadoInscripcion::PENDIENTE, '2027-01-01', 0, $otroEvento);
    Pago::factory()->deInscripcion($this->ana)->create(['monto' => 40]);
    $this->actingAs($this->registro);
    $this->url = route('eventos.inscripciones.index', $this->evento);
    $this->nombres = fn (string $consulta = '') => $this->get($this->url.$consulta)->assertOk()->viewData('inscripciones')->map(fn (Inscripcion $i) => $i->participante->nombres)->all();
});

it('lista solo las del evento, por fecha de inscripción, con su estado de pago y el resumen del cupo', function () {
    expect(($this->nombres)())->toBe(['Beto', 'Ana', 'Caro']);

    $respuesta = $this->get($this->url)->assertSee('1 confirmada · cupo de 5');
    assertEnLista($respuesta, 'Parcial', 'L 60.00', 'Sin costo', 'Pendiente');
});

it('filtra por estado y por pago, y busca por participante', function (string $consulta, array $esperado) {
    expect(($this->nombres)($consulta))->toBe($esperado);
})->with([
    'lista de espera, en orden de cola' => ['?estado=3', ['Beto', 'Caro']],
    'parcial' => ['?pago=Parcial', ['Ana']],
    'sin costo' => ['?pago=Sin+costo', ['Beto']],
    'por nombre' => ['?q=caro+pru', ['Caro']],
    'combinados' => ['?estado=3&pago=Pendiente', ['Caro']],
    'sin resultados, sin salirse del evento' => ['?q=Dani', []],
]);

it('el desempate es el id', function () {
    DB::enableQueryLog();
    ($this->nombres)();

    expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `fecha_inscripcion` asc, `inscripciones`.`id_inscripcion` asc');
});

it('la petición AJAX devuelve solo la tabla, y un filtro inválido da 422', function () {
    $this->get($this->url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Ana Prueba')->assertDontSee('data-list-form', false);
    $this->get($this->url.'?pago=Regalado', ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
});

it('el evento de otra organización es 404', function () {
    $this->actingAs(User::whereNull('id_organizacion')->first());
    $ajeno = Evento::factory()->deOrganizacion(Organizacion::factory()->create())->create();
    $this->actingAs($this->registro);

    $this->get(route('eventos.inscripciones.index', $ajeno))->assertNotFound();
});
