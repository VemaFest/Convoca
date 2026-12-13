<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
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
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($this->orgA)->enEstado(EstadoEvento::ABIERTO)->create(['nombre_evento' => 'Retiro', 'costo' => 500]);
    $this->eventoB = Evento::factory()->deOrganizacion($this->orgB)->enEstado(EstadoEvento::ABIERTO)->create();
    $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz', 'identidad' => '0601-1']);
    $this->ajeno = Participante::factory()->deOrganizacion($this->orgB)->create(['nombres' => 'Zoe', 'apellidos' => 'Ajena']);
    $this->actingAs($this->organizadorA);
});

function inscribirPorWeb(Evento $evento, int $participante, array $datos = [])
{
    return test()->post(route('eventos.inscripciones.store', $evento), ['id_participante' => $participante] + $datos);
}

it('inscribe como Pendiente, copiando el costo del evento y con la fecha de hoy', function () {
    inscribirPorWeb($this->evento, $this->ana->getKey(), ['observaciones' => 'Dieta sin gluten', 'monto' => 1, 'id_estado_inscripcion' => 2])
        ->assertSessionHas('ok', 'Ana Paz quedó inscrito en «Retiro».');

    $fila = DB::table('inscripciones')->first();
    expect($fila->monto)->toBe('500.00')
        ->and($fila->id_estado_inscripcion)->toBe(EstadoInscripcion::PENDIENTE)
        ->and($fila->fecha_inscripcion)->toBe(now()->toDateString())
        ->and($fila->observaciones)->toBe('Dieta sin gluten')
        ->and($fila->created_by)->toBe($this->organizadorA->id)
        ->and(strlen($fila->codigo_qr))->toBe(64);
});

it('el monto no cambia cuando cambia el costo del evento', function () {
    inscribirPorWeb($this->evento, $this->ana->getKey());
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['costo' => 900]);

    $this->get(route('inscripciones.show', Inscripcion::first()))->assertOk()->assertSee('L 500.00')->assertDontSee('L 900.00')->assertSee('Pendiente');
});

it('solo en un evento Abierto', function (int $estado) {
    Evento::factory()->deOrganizacion($this->orgA)->enEstado($estado)->create(); // siembra el estado del catálogo
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => $estado]);
    $this->actingAs($this->organizadorA);

    inscribirPorWeb($this->evento, $this->ana->getKey())->assertSessionHas('error');
    $this->get(route('eventos.inscripciones.create', $this->evento))->assertSessionHas('error');
    $this->get(route('eventos.show', $this->evento))->assertDontSee('Inscribir participante');
    expect(DB::table('inscripciones')->count())->toBe(0);
})->with([EstadoEvento::BORRADOR, EstadoEvento::CERRADO, EstadoEvento::FINALIZADO, EstadoEvento::CANCELADO]);

it('una sola por evento, y dice qué hacer con la que ya existe', function (int $estado, bool $borrada, string $mensaje) {
    $previa = Inscripcion::factory()->deEvento($this->evento)->deParticipante($this->ana)->enEstado($estado)->create();
    $this->actingAs($this->organizadorA);
    if ($borrada) {
        $previa->delete();
    }

    inscribirPorWeb($this->evento, $this->ana->getKey())->assertSessionHas('error');

    expect(session('error'))->toContain($mensaje)->and(DB::table('inscripciones')->count())->toBe(1);
})->with([
    'activa' => [EstadoInscripcion::PENDIENTE, false, 'ya tiene una inscripción'],
    'cancelada' => [EstadoInscripcion::CANCELADA, false, 'reactivala'],
    'en la papelera' => [EstadoInscripcion::PENDIENTE, true, 'restaurala'],
]);

it('valida', function (array $datos, string $campo) {
    inscribirPorWeb($this->evento, $this->ana->getKey(), $datos)->assertSessionHasErrors($campo);
    expect(DB::table('inscripciones')->count())->toBe(0);
})->with([
    'fecha mal escrita' => [['fecha_inscripcion' => '12/03/2027'], 'fecha_inscripcion'],
    'observaciones largas' => [['observaciones' => str_repeat('a', 256)], 'observaciones'],
]);

it('no inscribe a alguien de otra organización ni en un evento ajeno', function () {
    inscribirPorWeb($this->evento, $this->ajeno->getKey())->assertSessionHasErrors(['id_participante' => 'Elegí un participante de tu organización.']);
    inscribirPorWeb($this->eventoB, $this->ana->getKey())->assertNotFound();
    $this->get(route('eventos.inscripciones.create', $this->eventoB))->assertNotFound();
    $this->get(route('eventos.inscripciones.create', ['evento' => $this->evento, 'participante' => $this->ajeno->getKey()]))->assertNotFound();
    expect(DB::table('inscripciones')->count())->toBe(0);
});

it('el selector ofrece solo a quienes no tienen inscripción, y busca', function () {
    $luis = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Luis', 'apellidos' => 'Mejía']);
    $marta = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Marta', 'apellidos' => 'Ríos']);
    $borrada = Inscripcion::factory()->deEvento($this->evento)->deParticipante($marta)->create();
    $this->actingAs($this->organizadorA);
    $borrada->delete();
    $url = route('eventos.inscripciones.create', $this->evento);
    $ids = fn (string $consulta = '') => $this->get($url.$consulta)->assertOk()->viewData('participantes')->pluck('id_participante')->all();

    expect($ids())->toBe([$luis->getKey(), $this->ana->getKey()])
        ->and($ids('?q=0601'))->toBe([$this->ana->getKey()]);
    $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertSee('Mejía')->assertDontSee('data-list-form', false)->assertDontSee('Ajena');
    $this->get($url.'?participante='.$luis->getKey())->assertOk()->assertSee('Luis Mejía')->assertSee('L 500.00');
});

it('Registro de entrada ve la inscripción pero no inscribe', function () {
    $inscripcion = Inscripcion::factory()->deEvento($this->evento)->deParticipante($this->ana)->create();
    $this->actingAs($this->registroA);

    $this->get(route('inscripciones.show', $inscripcion))->assertOk();
    $this->get(route('eventos.inscripciones.create', $this->evento))->assertForbidden();
    inscribirPorWeb($this->evento, $this->ana->getKey())->assertForbidden();
    $this->get(route('eventos.show', $this->evento))->assertDontSee('Inscribir participante');
});

it('la inscripción de otra organización es 404', function () {
    $deB = Inscripcion::factory()->deEvento($this->eventoB)->deParticipante($this->ajeno)->create();
    $this->actingAs($this->organizadorA);

    $this->get(route('inscripciones.show', $deB))->assertNotFound();
});
