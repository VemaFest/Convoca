<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\User;
use Database\Factories\ComiteMiembroFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    ComiteMiembroFactory::asegurarRol(RolComite::COORDINADOR);
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null]);
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $evento = Evento::factory()->deOrganizacion($this->orgA)->create();
    $cancelado = Evento::factory()->deOrganizacion($this->orgA)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->comite = ComiteEvento::factory()->deEvento($evento)->create(['nombre_comite' => 'Logística']);
    $this->otro = ComiteEvento::factory()->deEvento($evento)->create();
    $this->viejo = ComiteEvento::factory()->deEvento($cancelado)->create();
    $this->ajeno = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion($this->orgB)->create())->create();
    $persona = fn (Organizacion $org, string $nombres, string $identidad) => Participante::factory()->deOrganizacion($org)
        ->create(['nombres' => $nombres, 'apellidos' => 'Prueba', 'identidad' => $identidad, 'correo_electronico' => strtolower($nombres).'@prueba.test']);
    $this->ana = $persona($this->orgA, 'Ana', '1111111111111');
    $this->beto = $persona($this->orgA, 'Beto', '2222222222222');
    $this->deB = $persona($this->orgB, 'Carla', '3333333333333');
    $this->actingAs($this->organizadorA);
});

describe('sumar y cambiar de rol', function () {
    it('suma a una persona de la organización con su rol (RF-M5-02), y a la misma en otro comité (RF-M5-04)', function () {
        $this->post(route('comites.miembros.store', $this->comite), ['id_participante' => $this->ana->getKey(), 'id_rol_comite' => RolComite::COORDINADOR])
            ->assertRedirect(route('comites.miembros.create', $this->comite))->assertSessionHas('ok', 'Ana Prueba quedó en el comité.');
        $this->post(route('comites.miembros.store', $this->otro), ['id_participante' => $this->ana->getKey(), 'id_rol_comite' => RolComite::MIEMBRO])->assertSessionHas('ok');

        $fila = DB::table('comite_miembros')->where('id_comite', $this->comite->getKey())->first();
        expect($fila->id_participante)->toBe($this->ana->getKey())->and($fila->id_rol_comite)->toBe(RolComite::COORDINADOR)
            ->and($fila->created_by)->toBe($this->organizadorA->id)->and(DB::table('comite_miembros')->count())->toBe(2);
    });

    it('no suma dos veces, ni a un ajeno o eliminado, ni con un rol que no existe (RF-M5-03, RN-02)', function () {
        $sumar = fn (int $persona, int $rol = RolComite::MIEMBRO) => $this->post(route('comites.miembros.store', $this->comite), ['id_participante' => $persona, 'id_rol_comite' => $rol]);
        $sumar($this->ana->getKey());

        $sumar($this->ana->getKey())->assertSessionHasErrors(['id_participante' => 'Esa persona ya está en este comité.']);
        DB::table('comite_miembros')->update(['deleted_at' => now()]);
        $sumar($this->ana->getKey())->assertSessionHasErrors(['id_participante' => 'Esa persona está en la papelera de este comité; restaurala en vez de agregarla de nuevo.']);
        $sumar($this->deB->getKey())->assertSessionHasErrors(['id_participante' => 'Elegí un participante de tu organización.']);
        $sumar($this->beto->getKey(), 9)->assertSessionHasErrors('id_rol_comite');
        DB::table('participantes')->where('id_participante', $this->beto->getKey())->update(['deleted_at' => now()]);
        $sumar($this->beto->getKey())->assertSessionHasErrors('id_participante');

        expect(DB::table('comite_miembros')->count())->toBe(1);
    });

    it('ofrece solo a los de la organización que no están en el comité, con búsqueda', function () {
        $this->post(route('comites.miembros.store', $this->comite), ['id_participante' => $this->ana->getKey(), 'id_rol_comite' => RolComite::MIEMBRO]);
        $nombres = fn (array $filtros = []) => $this->get(route('comites.miembros.create', [$this->comite] + $filtros))->assertOk()->viewData('participantes')->pluck('nombres')->all();

        expect($nombres())->toBe(['Beto'])->and($nombres(['q' => 'nadie']))->toBe([]);
        DB::table('comite_miembros')->update(['deleted_at' => now()]);
        expect($nombres())->toBe(['Beto']);
        $this->get(route('comites.miembros.create', $this->comite), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);
    });

    it('cambia el rol y nada más', function () {
        $miembro = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($this->ana)->create();
        $this->actingAs($this->organizadorA);

        $this->get(route('miembros.edit', $miembro))->assertOk()->assertSee('Rol de Ana Prueba');
        $this->put(route('miembros.update', $miembro), ['id_rol_comite' => RolComite::COORDINADOR, 'id_participante' => $this->beto->getKey()])
            ->assertRedirect(route('comites.show', $this->comite));
        $this->put(route('miembros.update', $miembro), ['id_rol_comite' => 9])->assertSessionHasErrors('id_rol_comite');

        $fila = DB::table('comite_miembros')->first();
        expect($fila->id_rol_comite)->toBe(RolComite::COORDINADOR)->and($fila->id_participante)->toBe($this->ana->getKey())
            ->and($fila->updated_by)->toBe($this->organizadorA->id);
    });

    it('en un evento terminado no se suma ni se cambia nada', function () {
        $miembro = ComiteMiembro::factory()->deComite($this->viejo)->deParticipante($this->ana)->create();
        $this->actingAs($this->organizadorA);
        $mensaje = 'Los comités de un evento Cancelado son de solo lectura.';

        $this->get(route('comites.miembros.create', $this->viejo))->assertSessionHas('error', $mensaje);
        $this->post(route('comites.miembros.store', $this->viejo), ['id_participante' => $this->beto->getKey(), 'id_rol_comite' => RolComite::MIEMBRO])->assertSessionHas('error', $mensaje);
        $this->put(route('miembros.update', $miembro), ['id_rol_comite' => RolComite::COORDINADOR])->assertSessionHas('error', $mensaje);
        $this->get(route('comites.show', $this->viejo))->assertOk()->assertDontSee(route('comites.miembros.create', $this->viejo), false)->assertDontSee(route('miembros.edit', $miembro), false);

        expect(DB::table('comite_miembros')->pluck('id_rol_comite')->all())->toBe([RolComite::MIEMBRO]);
    });

    it('los permisos y la organización se aplican', function () {
        $miembro = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($this->ana)->create();
        $deAjeno = ComiteMiembro::factory()->deComite($this->ajeno)->create();
        $datos = ['id_participante' => $this->beto->getKey(), 'id_rol_comite' => RolComite::MIEMBRO];

        $this->actingAs($this->registroA)->get(route('comites.miembros.create', $this->comite))->assertForbidden();
        $this->actingAs($this->registroA)->post(route('comites.miembros.store', $this->comite), $datos)->assertForbidden();
        $this->actingAs($this->registroA)->put(route('miembros.update', $miembro), ['id_rol_comite' => 1])->assertForbidden();
        $this->actingAs($this->adminA)->get(route('comites.miembros.create', $this->ajeno))->assertNotFound();
        $this->actingAs($this->adminA)->post(route('comites.miembros.store', $this->ajeno), $datos)->assertNotFound();
        $this->actingAs($this->adminA)->get(route('miembros.edit', $deAjeno))->assertNotFound();
        $this->actingAs($this->adminA)->put(route('miembros.update', $deAjeno), ['id_rol_comite' => 1])->assertNotFound();

        expect(DB::table('comite_miembros')->count())->toBe(2);
    });
});

describe('el equipo en la pantalla del comité', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        ComiteMiembro::factory()->deComite($this->comite)->deParticipante($this->beto)->create();
        ComiteMiembro::factory()->deComite($this->comite)->deParticipante($this->ana)->coordinador()->create();
        ComiteMiembro::factory()->deComite($this->otro)->create();
        $this->actingAs($this->adminA);
        $this->nombres = fn (array $filtros = []) => $this->get(route('comites.show', [$this->comite] + $filtros))->assertOk()
            ->viewData('miembros')->map(fn (ComiteMiembro $m) => $m->participante->nombres)->all();
    });

    it('lista solo el del comité, en el orden en que se sumaron', function () {
        DB::enableQueryLog();
        expect(($this->nombres)())->toBe(['Beto', 'Ana']);
        expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `id_miembro` asc');
        assertEnLista($this->get(route('comites.show', $this->comite)), 'Coordinador', '1111111111111')->assertSee('Mostrando 1–2 de 2');
    });

    it('busca por persona y filtra por rol', function () {
        expect(($this->nombres)(['q' => 'ana prue']))->toBe(['Ana'])
            ->and(($this->nombres)(['q' => '2222']))->toBe(['Beto'])
            ->and(($this->nombres)(['rol' => RolComite::COORDINADOR]))->toBe(['Ana'])
            ->and(($this->nombres)(['q' => 'nadie']))->toBe([]);
    });

    it('la petición AJAX recibe solo la tabla y un filtro inválido da 422', function () {
        $this->get(route('comites.show', $this->comite), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Ana Prueba')->assertDontSee('<html', false);
        $this->get(route('comites.show', [$this->comite, 'per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });
});

describe('quitar, papelera y restaurar', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->miembro = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($this->ana)->create();
        $this->segundo = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($this->beto)->coordinador()->create();
        $this->actingAs($this->adminA);
    });

    it('quita con borrado suave, lo muestra en la papelera y lo restaura', function () {
        $this->get(route('miembros.eliminar', $this->miembro))->assertOk();
        $this->delete(route('miembros.destroy', $this->miembro))->assertSessionHas('ok', 'Ana Prueba salió del comité.');

        expect(DB::table('comite_miembros')->where('id_miembro', $this->miembro->getKey())->value('deleted_by'))->toBe($this->adminA->id);
        assertEnLista($this->get(route('comites.miembros.papelera', $this->comite)), 'Ana Prueba')->assertSee('Mostrando 1–1 de 1');

        $this->post(route('miembros.restaurar', $this->miembro))->assertSessionHas('ok', 'Ana Prueba volvió al comité.');
        $this->post(route('miembros.restaurar', $this->miembro))->assertSessionHas('aviso');
        expect(DB::table('comite_miembros')->whereNull('deleted_at')->count())->toBe(2);
    });

    it('la papelera busca, filtra por rol y ordena por id', function () {
        $this->delete(route('miembros.destroy', $this->segundo));
        $this->delete(route('miembros.destroy', $this->miembro));
        $nombres = fn (array $filtros = []) => $this->get(route('comites.miembros.papelera', [$this->comite] + $filtros))->assertOk()
            ->viewData('miembros')->map(fn (ComiteMiembro $m) => $m->participante->nombres)->all();

        DB::enableQueryLog();
        expect($nombres())->toBe(['Ana', 'Beto']);
        expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `id_miembro` asc');
        expect($nombres(['q' => 'beto']))->toBe(['Beto'])->and($nombres(['rol' => RolComite::MIEMBRO]))->toBe(['Ana']);
    });

    it('en un evento terminado no se quita ni se restaura', function () {
        $this->actingAs($this->superadmin);
        $viejo = ComiteMiembro::factory()->deComite($this->viejo)->create();
        $this->actingAs($this->adminA);
        $mensaje = 'Los comités de un evento Cancelado son de solo lectura.';

        $this->get(route('miembros.eliminar', $viejo))->assertSessionHas('error', $mensaje);
        $this->delete(route('miembros.destroy', $viejo))->assertSessionHas('error', $mensaje);
        DB::table('comite_miembros')->where('id_miembro', $viejo->getKey())->update(['deleted_at' => now()]);
        $this->post(route('miembros.restaurar', $viejo))->assertSessionHas('error', $mensaje);
    });

    it('no se elimina a un participante que está en un comité de un evento sin terminar', function () {
        $mensaje = 'No se puede eliminar a Ana Prueba: está en 1 comité de eventos sin terminar. Sacá a esa persona del equipo primero.';
        $this->delete(route('participantes.destroy', $this->ana))->assertSessionHas('error', $mensaje);

        $this->delete(route('miembros.destroy', $this->miembro));
        $this->delete(route('participantes.destroy', $this->ana))->assertSessionHas('ok');

        // Ya eliminada, no vuelve al equipo hasta que se la restaure como participante.
        $this->post(route('miembros.restaurar', $this->miembro))->assertSessionHas('error');
        expect(DB::table('comite_miembros')->where('id_miembro', $this->miembro->getKey())->value('deleted_at'))->not->toBeNull();
    });

    it('en un evento terminado o con el comité en la papelera sí se elimina, y el comité no vuelve con un eliminado', function () {
        $this->actingAs($this->superadmin);
        $carla = Participante::factory()->deOrganizacion($this->orgA)->create();
        ComiteMiembro::factory()->deComite($this->viejo)->deParticipante($carla)->create();
        $this->actingAs($this->adminA);
        $this->delete(route('participantes.destroy', $carla))->assertSessionHas('ok');

        $this->delete(route('comites.destroy', $this->comite));
        $this->delete(route('participantes.destroy', $this->ana))->assertSessionHas('ok');
        $this->post(route('comites.restaurar', $this->comite))->assertSessionHas('error');
        expect(DB::table('comites_evento')->where('id_comite', $this->comite->getKey())->value('deleted_at'))->not->toBeNull();

        DB::table('participantes')->where('id_participante', $this->ana->getKey())->update(['deleted_at' => null]);
        $this->post(route('comites.restaurar', $this->comite))->assertSessionHas('ok');
    });

    it('la papelera y restaurar son solo del Administrador; lo ajeno es 404', function () {
        $this->actingAs($this->superadmin);
        $deAjeno = ComiteMiembro::factory()->deComite($this->ajeno)->create();

        $this->actingAs($this->organizadorA)->delete(route('miembros.destroy', $this->miembro))->assertSessionHas('ok');
        $this->actingAs($this->organizadorA)->get(route('comites.miembros.papelera', $this->comite))->assertForbidden();
        $this->actingAs($this->organizadorA)->post(route('miembros.restaurar', $this->miembro))->assertForbidden();
        $this->actingAs($this->registroA)->get(route('miembros.eliminar', $this->segundo))->assertForbidden();
        $this->actingAs($this->registroA)->delete(route('miembros.destroy', $this->segundo))->assertForbidden();
        $this->actingAs($this->adminA)->delete(route('miembros.destroy', $deAjeno))->assertNotFound();
        $this->actingAs($this->adminA)->post(route('miembros.restaurar', $deAjeno))->assertNotFound();
        $this->actingAs($this->adminA)->get(route('comites.miembros.papelera', $this->ajeno))->assertNotFound();
    });
});
