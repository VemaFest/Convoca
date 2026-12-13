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

/**
 * ERS §8.3, RN-38, RN-39, RN-40 y RN-41.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->org = $org;
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->registro = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create(['cupo' => 1, 'costo' => 500]);
    $this->con = function (int $estado, string $nombre = 'Ana') use ($org): Inscripcion {
        $participante = Participante::factory()->deOrganizacion($org)->create(['nombres' => $nombre, 'apellidos' => 'Paz']);

        return Inscripcion::factory()->deEvento($this->evento)->deParticipante($participante)->enEstado($estado)->create();
    };
    $this->cambiar = fn (Inscripcion $i, int $destino) => $this->actingAs($this->organizador)->patch(route('inscripciones.estado', $i), ['estado' => $destino]);
});

function estadoDe(Inscripcion $inscripcion): int
{
    return (int) DB::table('inscripciones')->where('id_inscripcion', $inscripcion->getKey())->value('id_estado_inscripcion');
}

it('confirma una Pendiente cuando hay lugar y registra quién', function () {
    $ana = ($this->con)(EstadoInscripcion::PENDIENTE);

    ($this->cambiar)($ana, EstadoInscripcion::CONFIRMADA)->assertSessionHas('ok', 'Ana Paz: inscripción Confirmada.');

    expect(estadoDe($ana))->toBe(EstadoInscripcion::CONFIRMADA)
        ->and(DB::table('inscripciones')->where('id_inscripcion', $ana->getKey())->value('updated_by'))->toBe($this->organizador->id);
});

it('sin lugar, confirmar la manda a Lista de espera y dice por qué', function () {
    ($this->con)(EstadoInscripcion::CONFIRMADA, 'Beto');
    $ana = ($this->con)(EstadoInscripcion::PENDIENTE);

    ($this->cambiar)($ana, EstadoInscripcion::CONFIRMADA)->assertSessionMissing('ok');

    expect(session('aviso'))->toContain('No se confirmó a Ana Paz')->toContain('cupo de 1')->toContain('Lista de espera')
        ->and(estadoDe($ana))->toBe(EstadoInscripcion::LISTA_ESPERA);
});

it('promover sin lugar la deja donde está con el motivo; al liberarse un cupo, promueve', function () {
    $beto = ($this->con)(EstadoInscripcion::CONFIRMADA, 'Beto');
    $ana = ($this->con)(EstadoInscripcion::LISTA_ESPERA);

    ($this->cambiar)($ana, EstadoInscripcion::CONFIRMADA)->assertSessionHas('error');
    expect(session('error'))->toContain('sigue lleno')->and(estadoDe($ana))->toBe(EstadoInscripcion::LISTA_ESPERA);

    ($this->cambiar)($beto, EstadoInscripcion::CANCELADA)->assertSessionHas('ok');
    ($this->cambiar)($ana, EstadoInscripcion::CONFIRMADA)->assertSessionHas('ok');
    expect(estadoDe($ana))->toBe(EstadoInscripcion::CONFIRMADA);
});

it('cancelar conserva los pagos y libera el cupo', function () {
    $ana = ($this->con)(EstadoInscripcion::CONFIRMADA);
    Pago::factory()->deInscripcion($ana)->create(['monto' => 200]);

    ($this->cambiar)($ana, EstadoInscripcion::CANCELADA);

    expect(DB::table('pagos')->whereNull('deleted_at')->count())->toBe(1)
        ->and((int) DB::table('vista_eventos_resumen')->value('inscritos_confirmados'))->toBe(0);
});

it('reactivar vuelve a Pendiente si hay lugar, con el mismo monto aunque el evento haya cambiado de precio', function () {
    $ana = ($this->con)(EstadoInscripcion::CANCELADA);
    DB::table('inscripciones')->where('id_inscripcion', $ana->getKey())->update(['monto' => 500]);
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['costo' => 900]);

    ($this->cambiar)($ana, EstadoInscripcion::PENDIENTE)->assertSessionHas('ok');

    expect(estadoDe($ana))->toBe(EstadoInscripcion::PENDIENTE)
        ->and(DB::table('inscripciones')->where('id_inscripcion', $ana->getKey())->value('monto'))->toBe('500.00')
        ->and(DB::table('inscripciones')->count())->toBe(1);
});

it('reactivar con el cupo lleno va a Lista de espera y lo dice', function () {
    ($this->con)(EstadoInscripcion::CONFIRMADA, 'Beto');
    $ana = ($this->con)(EstadoInscripcion::CANCELADA);

    ($this->cambiar)($ana, EstadoInscripcion::PENDIENTE);

    expect(session('aviso'))->toContain('se reactivó en Lista de espera')->and(estadoDe($ana))->toBe(EstadoInscripcion::LISTA_ESPERA);
});

it('rechaza las transiciones que §8.3 no tiene', function (int $desde, int $destino) {
    $ana = ($this->con)($desde);

    ($this->cambiar)($ana, $destino)->assertSessionHas('error');

    expect(estadoDe($ana))->toBe($desde);
})->with([
    'confirmada a pendiente' => [EstadoInscripcion::CONFIRMADA, EstadoInscripcion::PENDIENTE],
    'confirmada a espera' => [EstadoInscripcion::CONFIRMADA, EstadoInscripcion::LISTA_ESPERA],
    'cancelada a confirmada' => [EstadoInscripcion::CANCELADA, EstadoInscripcion::CONFIRMADA],
    'confirmada a confirmada' => [EstadoInscripcion::CONFIRMADA, EstadoInscripcion::CONFIRMADA],
]);

it('Pendiente y Lista de espera van y vienen', function () {
    $ana = ($this->con)(EstadoInscripcion::PENDIENTE);
    ($this->cambiar)($ana, EstadoInscripcion::LISTA_ESPERA)->assertSessionHas('ok');
    ($this->cambiar)($ana, EstadoInscripcion::PENDIENTE)->assertSessionHas('ok');

    expect(estadoDe($ana))->toBe(EstadoInscripcion::PENDIENTE);
});

it('cambia en Abierto y Cerrado, y no en Finalizado ni Cancelado', function (int $estadoEvento, bool $cambia) {
    $ana = ($this->con)(EstadoInscripcion::PENDIENTE);
    Evento::factory()->deOrganizacion($this->org)->enEstado($estadoEvento)->create(); // siembra el estado
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => $estadoEvento]);

    $respuesta = ($this->cambiar)($ana, EstadoInscripcion::CONFIRMADA);

    $respuesta->assertSessionHas($cambia ? 'ok' : 'error');
    expect(estadoDe($ana))->toBe($cambia ? EstadoInscripcion::CONFIRMADA : EstadoInscripcion::PENDIENTE);
    $detalle = $this->get(route('inscripciones.show', $ana));
    $cambia ? $detalle->assertSee('Cancelar inscripción') : $detalle->assertDontSee('Cancelar inscripción');
})->with([
    [EstadoEvento::ABIERTO, true],
    [EstadoEvento::CERRADO, true],
    [EstadoEvento::FINALIZADO, false],
    [EstadoEvento::CANCELADO, false],
]);

it('el listado ofrece Confirmar o Promover según el estado', function () {
    ($this->con)(EstadoInscripcion::PENDIENTE);
    ($this->con)(EstadoInscripcion::LISTA_ESPERA, 'Beto');
    $this->actingAs($this->organizador);

    assertEnLista($this->get(route('eventos.inscripciones.index', $this->evento)), 'Confirmar', 'Promover');
});

it('Registro de entrada no cambia estados', function () {
    $ana = ($this->con)(EstadoInscripcion::PENDIENTE);
    $this->actingAs($this->registro);

    $this->patch(route('inscripciones.estado', $ana), ['estado' => EstadoInscripcion::CONFIRMADA])->assertForbidden();
    $this->get(route('inscripciones.show', $ana))->assertDontSee('Cancelar inscripción');
    expect(estadoDe($ana))->toBe(EstadoInscripcion::PENDIENTE);
});

it('la de otra organización es 404', function () {
    $this->actingAs(User::whereNull('id_organizacion')->first());
    $ajena = Inscripcion::factory()->create();

    ($this->cambiar)($ajena, EstadoInscripcion::CANCELADA)->assertNotFound();
    expect(estadoDe($ajena))->toBe(EstadoInscripcion::PENDIENTE);
});
