<?php

use App\Enums\Rol;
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
    $this->orgA = Organizacion::factory()->create();
    $orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $evento = Evento::factory()->deOrganizacion($this->orgA)->create();
    $cancelado = Evento::factory()->deOrganizacion($this->orgA)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->comite = ComiteEvento::factory()->deEvento($evento)->create(['nombre_comite' => 'Logística']);
    $otro = ComiteEvento::factory()->deEvento($evento)->create();
    $this->viejo = ComiteEvento::factory()->deEvento($cancelado)->create();
    $this->ajeno = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion($orgB)->create())->create();
    $persona = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Prueba']);
    $this->miembro = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($persona)->create();
    $this->deOtroComite = ComiteMiembro::factory()->deComite($otro)->create();
    $this->actingAs($this->organizadorA);
});

function datosDeTarea(array $cambios = []): array
{
    return array_merge(['titulo' => 'Alquilar sillas', 'descripcion' => 'Cien sillas', 'fecha_limite' => '2027-03-01'], $cambios);
}

describe('crear y editar', function () {
    it('crea la tarea Pendiente en el comité de la URL, con o sin responsable (RF-M5-05, 06)', function () {
        $this->post(route('comites.tareas.store', $this->comite), datosDeTarea(['id_estado_tarea' => EstadoTarea::COMPLETADA, 'id_comite' => $this->ajeno->getKey()]))
            ->assertRedirect(route('comites.tareas.index', $this->comite))->assertSessionHas('ok', 'Tarea «Alquilar sillas» creada.');
        $this->post(route('comites.tareas.store', $this->comite), datosDeTarea(['titulo' => 'Sonido', 'id_miembro' => $this->miembro->getKey()]))->assertSessionHas('ok');

        $filas = DB::table('tareas_comite')->orderBy('id_tarea')->get();
        expect($filas->pluck('id_comite')->unique()->all())->toBe([$this->comite->getKey()])
            ->and($filas->pluck('id_estado_tarea')->all())->toBe([EstadoTarea::PENDIENTE, EstadoTarea::PENDIENTE])
            ->and($filas->pluck('id_miembro')->all())->toBe([null, $this->miembro->getKey()])
            ->and($filas[0]->fecha_limite)->toBe('2027-03-01')->and($filas[0]->created_by)->toBe($this->organizadorA->id);
    });

    it('valida, y el responsable solo puede ser un miembro vigente de ese comité', function (array $cambios, string $campo) {
        $this->post(route('comites.tareas.store', $this->comite), datosDeTarea($cambios))->assertSessionHasErrors($campo);

        expect(DB::table('tareas_comite')->count())->toBe(0);
    })->with([
        'sin título' => [['titulo' => ''], 'titulo'],
        'título largo' => [['titulo' => str_repeat('a', 151)], 'titulo'],
        'descripción larga' => [['descripcion' => str_repeat('a', 2001)], 'descripcion'],
        'fecha ilegible' => [['fecha_limite' => 'mañana'], 'fecha_limite'],
        'miembro que no existe' => [['id_miembro' => 999999], 'id_miembro'],
    ]);

    it('ni de otro comité ni ya quitado, y el selector solo ofrece el equipo', function () {
        $this->post(route('comites.tareas.store', $this->comite), datosDeTarea(['id_miembro' => $this->deOtroComite->getKey()]))
            ->assertSessionHasErrors(['id_miembro' => 'Elegí a alguien del equipo de este comité.']);
        expect($this->get(route('comites.tareas.create', $this->comite))->assertOk()->viewData('equipo'))->toBe([$this->miembro->getKey() => 'Ana Prueba']);

        DB::table('comite_miembros')->where('id_miembro', $this->miembro->getKey())->update(['deleted_at' => now()]);
        $this->post(route('comites.tareas.store', $this->comite), datosDeTarea(['id_miembro' => $this->miembro->getKey()]))->assertSessionHasErrors('id_miembro');

        expect(DB::table('tareas_comite')->count())->toBe(0);
    });

    it('edita, reasigna y desasigna (RF-M5-11)', function () {
        $tarea = TareaComite::factory()->deComite($this->comite)->create();
        $this->actingAs($this->organizadorA);
        $this->get(route('tareas.edit', $tarea))->assertOk();

        $this->put(route('tareas.update', $tarea), datosDeTarea(['id_miembro' => $this->miembro->getKey()]))->assertSessionHas('ok', 'Tarea «Alquilar sillas» actualizada.');
        expect(DB::table('tareas_comite')->value('id_miembro'))->toBe($this->miembro->getKey())
            ->and(DB::table('tareas_comite')->value('updated_by'))->toBe($this->organizadorA->id);

        $this->put(route('tareas.update', $tarea), datosDeTarea(['id_miembro' => $this->deOtroComite->getKey()]))->assertSessionHasErrors('id_miembro');
        $this->put(route('tareas.update', $tarea), datosDeTarea(['id_miembro' => '']))->assertSessionHas('ok');
        expect(DB::table('tareas_comite')->value('id_miembro'))->toBeNull();
    });

    it('en un evento terminado no se crea ni se edita', function () {
        $tarea = TareaComite::factory()->deComite($this->viejo)->create(['titulo' => 'Vieja']);
        $this->actingAs($this->organizadorA);
        $mensaje = 'Los comités de un evento Cancelado son de solo lectura.';

        $this->get(route('comites.tareas.create', $this->viejo))->assertSessionHas('error', $mensaje);
        $this->post(route('comites.tareas.store', $this->viejo), datosDeTarea())->assertSessionHas('error', $mensaje);
        $this->put(route('tareas.update', $tarea), datosDeTarea())->assertSessionHas('error', $mensaje);
        $this->get(route('comites.tareas.index', $this->viejo))->assertOk()->assertDontSee(route('tareas.edit', $tarea), false);

        expect(DB::table('tareas_comite')->pluck('titulo')->all())->toBe(['Vieja']);
    });

    it('los permisos y la organización se aplican', function () {
        $tarea = TareaComite::factory()->deComite($this->comite)->create();
        $deAjeno = TareaComite::factory()->deComite($this->ajeno)->create();

        $this->actingAs($this->registroA)->get(route('comites.tareas.index', $this->comite))->assertForbidden();
        $this->actingAs($this->registroA)->post(route('comites.tareas.store', $this->comite), datosDeTarea())->assertForbidden();
        $this->actingAs($this->registroA)->put(route('tareas.update', $tarea), datosDeTarea())->assertForbidden();
        $this->actingAs($this->adminA)->get(route('comites.tareas.index', $this->ajeno))->assertNotFound();
        $this->actingAs($this->adminA)->post(route('comites.tareas.store', $this->ajeno), datosDeTarea())->assertNotFound();
        $this->actingAs($this->adminA)->get(route('tareas.edit', $deAjeno))->assertNotFound();
        $this->actingAs($this->adminA)->put(route('tareas.update', $deAjeno), datosDeTarea())->assertNotFound();

        expect(DB::table('tareas_comite')->count())->toBe(2);
    });
});

it('al quitar a alguien con tareas, avisa que quedan sin responsable', function (int $tareas, string $aviso) {
    $this->actingAs($this->superadmin);
    foreach (range(1, $tareas) as $i) {
        $tarea = TareaComite::factory()->deComite($this->comite)->create();
        $tarea->id_miembro = $this->miembro->getKey();
        $tarea->save();
    }

    $this->actingAs($this->organizadorA)->get(route('miembros.eliminar', $this->miembro))->assertOk()->assertSee($aviso);
})->with([
    'una' => [1, 'La tarea que tiene a cargo queda sin responsable.'],
    'dos' => [2, 'Las 2 tareas que tiene a cargo quedan sin responsable.'],
]);

describe('listado', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $de = TareaComite::factory()->deComite($this->comite);
        $de->create(['titulo' => 'Sillas 100%', 'descripcion' => 'alquiler', 'fecha_limite' => '2027-03-01']);
        $de->create(['titulo' => 'Sonido']);
        TareaComite::factory()->deComite($this->viejo)->create(['titulo' => 'De otro comité', 'descripcion' => 'alquiler']);
        $this->actingAs($this->adminA);
        $this->titulos = fn (array $filtros = []) => $this->get(route('comites.tareas.index', [$this->comite] + $filtros))->assertOk()->viewData('tareas')->pluck('titulo')->all();
    });

    it('lista las del comité con su pestaña, y busca en título y descripción con comodines literales', function () {
        assertEnLista($this->get(route('comites.tareas.index', $this->comite)), 'Sin asignar', '01/03/2027', 'Sin fecha')
            ->assertSee('aria-current="page">Tareas', false)->assertDontSee('De otro comité');

        expect(($this->titulos)())->toBe(['Sillas 100%', 'Sonido'])
            ->and(($this->titulos)(['q' => 'alquiler']))->toBe(['Sillas 100%'])
            ->and(($this->titulos)(['q' => '100%']))->toBe(['Sillas 100%'])
            ->and(($this->titulos)(['q' => '0']))->toBe(['Sillas 100%'])
            ->and(($this->titulos)(['q' => '_']))->toBe([])
            ->and(($this->titulos)(['q' => 'De otro']))->toBe([]);
        $this->get(route('comites.show', $this->comite))->assertSee(route('comites.tareas.index', $this->comite), false);
    });

    it('ordena por id, también cuando la base ya las devolvería así', function () {
        DB::enableQueryLog();
        ($this->titulos)();

        expect(collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_starts_with($sql, 'select * from `tareas_comite`')))
            ->toContain('order by `id_estado_tarea` asc, fecha_limite is null, `fecha_limite` asc, `id_tarea` asc');
    });

    it('la petición AJAX recibe solo la tabla y un filtro inválido da 422', function () {
        $this->get(route('comites.tareas.index', $this->comite), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);
        $this->get(route('comites.tareas.index', [$this->comite, 'per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });
});

describe('tablero (RF-M5-09)', function () {
    beforeEach(function () {
        $this->travelTo('2027-03-10 23:30:00');
        $this->actingAs($this->superadmin);
        $de = TareaComite::factory()->deComite($this->comite);
        $de->enEstado(EstadoTarea::COMPLETADA)->create(['titulo' => 'Hecha', 'fecha_limite' => '2027-03-01']);
        $de->create(['titulo' => 'Sin fecha']);
        $de->create(['titulo' => 'Para hoy', 'fecha_limite' => '2027-03-10']);
        $de->create(['titulo' => 'Atrasada', 'fecha_limite' => '2027-03-09']);
        $de->enEstado(EstadoTarea::EN_PROCESO)->create(['titulo' => 'Andando', 'fecha_limite' => '2027-02-01']);
        $de->enEstado(EstadoTarea::CANCELADA)->create(['titulo' => 'Anulada', 'fecha_limite' => '2027-03-01']);
        $this->actingAs($this->adminA);
        $this->titulos = fn (array $filtros = []) => $this->get(route('comites.tareas.index', [$this->comite] + $filtros))->assertOk()->viewData('tareas')->pluck('titulo')->all();
    });

    it('agrupa por estado y, dentro, por fecha límite, con las sin fecha al final', function () {
        expect(($this->titulos)())->toBe(['Atrasada', 'Para hoy', 'Sin fecha', 'Andando', 'Hecha', 'Anulada']);

        $this->get(route('comites.tareas.index', $this->comite))->assertSeeInOrder(['scope="rowgroup"', 'Pendiente', 'Atrasada', 'En proceso', 'Andando', 'Completada', 'Hecha', 'Cancelada', 'Anulada'], false);
    });

    it('marca las vencidas, que no son ni las de hoy ni las cerradas', function () {
        $this->get(route('comites.tareas.index', $this->comite))->assertSee('Vencida el 09/03/2027')->assertSee('Vencida el 01/02/2027')
            ->assertDontSee('Vencida el 10/03/2027')->assertDontSee('Vencida el 01/03/2027');

        expect(($this->titulos)(['vencidas' => 1]))->toBe(['Atrasada', 'Andando'])
            ->and(($this->titulos)(['vencidas' => 0]))->toHaveCount(6);
    });

    it('filtra por estado, y uno que no existe da error', function () {
        expect(($this->titulos)(['estado' => EstadoTarea::EN_PROCESO]))->toBe(['Andando']);
        $this->get(route('comites.tareas.index', [$this->comite, 'estado' => 9]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });
});

describe('borrar, papelera y restaurar', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->tarea = TareaComite::factory()->deComite($this->comite)->create(['titulo' => 'Sillas']);
        $this->tarea->id_miembro = $this->miembro->getKey();
        $this->tarea->save();
        TareaComite::factory()->deComite($this->comite)->create(['titulo' => 'Sonido']);
        $this->vieja = TareaComite::factory()->deComite($this->viejo)->create(['titulo' => 'Vieja']);
        $this->deAjeno = TareaComite::factory()->deComite($this->ajeno)->create();
        $this->actingAs($this->adminA);
        $this->enPapelera = fn (array $filtros = []) => $this->get(route('comites.tareas.papelera', [$this->comite] + $filtros))->assertOk()->viewData('tareas')->pluck('titulo')->all();
        $this->borradaEl = fn (TareaComite $tarea) => DB::table('tareas_comite')->where('id_tarea', $tarea->getKey())->value('deleted_at');
    });

    it('confirma, manda a la papelera con auditoría y restaura con su responsable', function () {
        $this->get(route('tareas.eliminar', $this->tarea))->assertOk()->assertSee('¿Eliminar la tarea «Sillas»?');
        $this->delete(route('tareas.destroy', $this->tarea))->assertRedirect(route('comites.tareas.index', $this->comite))->assertSessionHas('ok', 'Tarea «Sillas» enviada a la papelera.');
        expect(($this->borradaEl)($this->tarea))->not->toBeNull()
            ->and(DB::table('tareas_comite')->where('id_tarea', $this->tarea->getKey())->value('deleted_by'))->toBe($this->adminA->id)
            ->and(($this->enPapelera)())->toBe(['Sillas'])
            ->and(($this->enPapelera)(['q' => 'Sonido']))->toBe([]);
        $this->get(route('comites.tareas.index', $this->comite))->assertDontSee('Sillas')->assertSee('Sonido');

        $this->post(route('tareas.restaurar', $this->tarea))->assertSessionHas('ok', 'Tarea «Sillas» restaurada.');
        expect(($this->borradaEl)($this->tarea))->toBeNull()
            ->and(DB::table('tareas_comite')->where('id_tarea', $this->tarea->getKey())->value('id_miembro'))->toBe($this->miembro->getKey());
        $this->post(route('tareas.restaurar', $this->tarea))->assertSessionHas('aviso', 'Esa tarea no estaba en la papelera.');
    });

    it('en un evento terminado ni se elimina ni se restaura', function () {
        $mensaje = 'Los comités de un evento Cancelado son de solo lectura.';
        $this->get(route('tareas.eliminar', $this->vieja))->assertSessionHas('error', $mensaje);
        $this->delete(route('tareas.destroy', $this->vieja))->assertSessionHas('error', $mensaje);
        expect(($this->borradaEl)($this->vieja))->toBeNull();

        DB::table('tareas_comite')->where('id_tarea', $this->vieja->getKey())->update(['deleted_at' => now()]);
        $this->post(route('tareas.restaurar', $this->vieja))->assertSessionHas('error', $mensaje);
        expect(($this->borradaEl)($this->vieja))->not->toBeNull();
        $this->get(route('comites.tareas.papelera', $this->viejo))->assertDontSee(route('tareas.restaurar', $this->vieja), false);
    });

    it('la papelera y restaurar son del Administrador, y lo ajeno no existe', function () {
        $this->actingAs($this->organizadorA);
        $this->get(route('comites.tareas.index', $this->comite))->assertDontSee(route('comites.tareas.papelera', $this->comite), false);
        $this->delete(route('tareas.destroy', $this->tarea))->assertSessionHas('ok');
        $this->get(route('comites.tareas.papelera', $this->comite))->assertForbidden();
        $this->post(route('tareas.restaurar', $this->tarea))->assertForbidden();
        $this->actingAs($this->registroA)->delete(route('tareas.destroy', $this->tarea))->assertNotFound();
        $this->actingAs($this->registroA)->get(route('tareas.eliminar', $this->vieja))->assertForbidden();
        $this->actingAs($this->registroA)->delete(route('tareas.destroy', $this->vieja))->assertForbidden();

        $this->actingAs($this->adminA);
        $this->delete(route('tareas.destroy', $this->deAjeno))->assertNotFound();
        $this->get(route('comites.tareas.papelera', $this->ajeno))->assertNotFound();
        expect(($this->borradaEl)($this->deAjeno))->toBeNull();
    });
});
