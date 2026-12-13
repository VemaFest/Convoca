<?php

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\TareaComite;
use App\Models\User;
use App\Services\TareaService;
use Database\Factories\ComiteMiembroFactory;
use Database\Factories\TareaComiteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    foreach ([1, 2, 3, 4] as $estado) {
        TareaComiteFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $evento = Evento::factory()->deOrganizacion($org)->create(['nombre_evento' => 'Retiro']);
    $cancelado = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->comite = ComiteEvento::factory()->deEvento($evento)->create(['nombre_comite' => 'Logística']);
    $this->viejo = ComiteEvento::factory()->deEvento($cancelado)->create();

    $this->participante = function (?Participante $persona, Rol $rol = Rol::Participante) use ($org): User {
        $user = User::factory()->deOrganizacion($org)->conRol($rol)->create();
        $user->id_participante = $persona?->getKey();
        $user->save();

        return $user;
    };
    $ana = Participante::factory()->deOrganizacion($org)->create();
    $beto = Participante::factory()->deOrganizacion($org)->create();
    $this->miembroAna = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($ana)->create();
    $this->miembroBeto = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($beto)->create();
    $this->viejaAna = ComiteMiembro::factory()->deComite($this->viejo)->deParticipante($ana)->create();
    $this->tareaDe = function (ComiteEvento $comite, ?ComiteMiembro $miembro, string $titulo, int $estado = EstadoTarea::PENDIENTE): TareaComite {
        $actual = auth()->user();
        $this->actingAs($this->superadmin);
        $tarea = TareaComite::factory()->deComite($comite)->enEstado($estado)->create(['titulo' => $titulo]);
        $tarea->id_miembro = $miembro?->getKey();
        $tarea->save();
        if ($actual !== null) {
            $this->actingAs($actual);
        }

        return $tarea;
    };
    $this->deAna = ($this->tareaDe)($this->comite, $this->miembroAna, 'De Ana');
    $this->deBeto = ($this->tareaDe)($this->comite, $this->miembroBeto, 'De Beto');
    $this->deNadie = ($this->tareaDe)($this->comite, null, 'De nadie');
    $this->ana = ($this->participante)($ana);
    $this->sinVinculo = ($this->participante)(null);
    $this->registroBeto = ($this->participante)($beto, Rol::RegistroEntrada);
    $this->actingAs($this->adminA);
    $this->estado = fn (TareaComite $tarea) => DB::table('tareas_comite')->where('id_tarea', $tarea->getKey())->value('id_estado_tarea');
    $this->pasar = fn (TareaComite $tarea, int $estado) => $this->patch(route('tareas.estado', $tarea), ['id_estado_tarea' => $estado]);
});

it('sigue la máquina de estados (RF-M5-07)', function (int $desde, int $hacia, bool $vale) {
    $tarea = ($this->tareaDe)($this->comite, null, 'X', $desde);

    $respuesta = ($this->pasar)($tarea, $hacia);

    $vale ? $respuesta->assertSessionHas('ok') : $respuesta->assertSessionHas('error');
    expect(($this->estado)($tarea))->toBe($vale ? $hacia : $desde);
})->with(function () {
    $validas = ['1-2', '1-4', '2-3', '2-4', '3-4'];
    foreach ([1, 2, 3, 4] as $desde) {
        foreach ([1, 2, 3, 4] as $hacia) {
            yield "{$desde} a {$hacia}" => [$desde, $hacia, in_array("{$desde}-{$hacia}", $validas, true)];
        }
    }
});

it('registra quién cambió el estado, lo anuncia y rechaza uno que no existe', function () {
    ($this->pasar)($this->deAna, 2)->assertRedirect(route('comites.tareas.index', $this->comite))->assertSessionHas('ok', 'Tarea «De Ana»: En proceso.');
    expect(DB::table('tareas_comite')->where('id_tarea', $this->deAna->getKey())->value('updated_by'))->toBe($this->adminA->id);

    ($this->pasar)($this->deAna, 9)->assertSessionHasErrors('id_estado_tarea');
});

it('el responsable cambia el estado de las suyas, y solo eso (RF-M5-08)', function () {
    $this->actingAs($this->ana);

    ($this->pasar)($this->deAna, 2)->assertRedirect(route('mis-tareas'))->assertSessionHas('ok');
    ($this->pasar)($this->deBeto, 2)->assertForbidden();
    ($this->pasar)($this->deNadie, 2)->assertForbidden();
    $this->get(route('tareas.cancelar', $this->deAna))->assertOk()->assertSee('¿Cancelar la tarea «De Ana»?');
    $this->get(route('tareas.cancelar', $this->deBeto))->assertForbidden();
    $this->get(route('tareas.edit', $this->deAna))->assertForbidden();
    $this->put(route('tareas.update', $this->deAna), ['titulo' => 'Otra'])->assertForbidden();
    $this->get(route('comites.tareas.index', $this->comite))->assertForbidden();

    expect([($this->estado)($this->deAna), ($this->estado)($this->deBeto), ($this->estado)($this->deNadie)])->toBe([2, 1, 1]);
});

it('sin el rol Participante o sin vínculo no hay tareas propias', function () {
    $this->actingAs($this->registroBeto);
    ($this->pasar)($this->deBeto, 2)->assertForbidden();
    $this->get(route('mis-tareas'))->assertForbidden();

    $this->actingAs($this->sinVinculo);
    ($this->pasar)($this->deNadie, 2)->assertForbidden();
    expect($this->get(route('mis-tareas'))->assertOk()->viewData('tareas')->total())->toBe(0);
});

it('lista en Mis tareas solo las propias, con su comité y su evento, sin lo que está en la papelera', function () {
    ($this->tareaDe)($this->viejo, $this->viejaAna, 'De un evento cancelado');
    $this->actingAs($this->ana);
    $titulos = fn (array $filtros = []) => $this->get(route('mis-tareas', $filtros))->assertOk()->viewData('tareas')->pluck('titulo')->all();

    $this->get(route('mis-tareas'))->assertSee('Logística')->assertSee('Retiro')->assertSee('Mis tareas')->assertDontSee('De Beto')
        ->assertSee(route('tareas.cancelar', $this->deAna), false)->assertDontSee(route('tareas.edit', $this->deAna), false);
    expect($titulos())->toBe(['De Ana', 'De un evento cancelado'])
        ->and($titulos(['q' => 'Beto']))->toBe([])
        ->and($titulos(['estado' => 2]))->toBe([]);
    $this->get(route('mis-tareas'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);

    DB::table('comites_evento')->where('id_comite', $this->viejo->getKey())->update(['deleted_at' => now()]);
    expect($titulos())->toBe(['De Ana']);
});

it('en un evento terminado nadie cambia el estado', function () {
    $tarea = ($this->tareaDe)($this->viejo, $this->viejaAna, 'Vieja');
    $mensaje = 'Los comités de un evento Cancelado son de solo lectura.';

    foreach ([$this->adminA, $this->ana] as $quien) {
        $this->actingAs($quien);
        ($this->pasar)($tarea, 2)->assertSessionHas('error', $mensaje);
        $this->get(route('tareas.cancelar', $tarea))->assertSessionHas('error', $mensaje);
    }
    $this->get(route('mis-tareas'))->assertDontSee(route('tareas.estado', $tarea), false);
    expect(($this->estado)($tarea))->toBe(1);
});

it('el servicio no deja al responsable mover una tarea que ya se reasignó', function () {
    expect(fn () => app(TareaService::class)->cambiarEstado($this->deAna, 2, (int) $this->miembroBeto->id_participante))
        ->toThrow(ReglaDeNegocio::class, 'Esa tarea ya no está a tu cargo.');
});

it('decide con la fila vigente, no con la que se leyó antes', function () {
    $leida = TareaComite::findOrFail($this->deNadie->getKey());
    app(TareaService::class)->cambiarEstado(TareaComite::findOrFail($this->deNadie->getKey()), 4);

    expect(fn () => app(TareaService::class)->cambiarEstado($leida, 2))->toThrow(ReglaDeNegocio::class, 'Una tarea Cancelada no puede pasar a En proceso.')
        ->and(($this->estado)($this->deNadie))->toBe(4);
});

it('el menú ofrece Mis tareas solo a quien tiene el rol Participante', function () {
    $this->actingAs($this->ana)->get(route('mis-tareas'))->assertSee('href="'.route('mis-tareas').'"', false);
    $this->actingAs($this->adminA)->get(route('comites.tareas.index', $this->comite))->assertDontSee('href="'.route('mis-tareas').'"', false);
});
