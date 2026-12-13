<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\User;
use App\Queries\ComiteQuery;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->eventoA = Evento::factory()->deOrganizacion($this->orgA)->create(['nombre_evento' => 'Retiro anual']);
    $this->eventoB = Evento::factory()->deOrganizacion($this->orgB)->create();
    $this->cancelado = Evento::factory()->deOrganizacion($this->orgA)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->actingAs($this->organizadorA);
});

function datosDeComite(array $cambios = []): array
{
    return array_merge(['nombre_comite' => 'Logística', 'descripcion' => 'Sillas y sonido'], $cambios);
}

describe('crear', function () {
    it('guarda el comité en el evento de la URL (RF-M5-01)', function () {
        $this->post(route('eventos.comites.store', $this->eventoA), datosDeComite(['id_evento' => $this->eventoB->getKey()]))
            ->assertRedirect(route('eventos.comites.index', $this->eventoA))->assertSessionHas('ok', 'Comité «Logística» creado.');

        $fila = DB::table('comites_evento')->first();
        expect($fila->id_evento)->toBe($this->eventoA->getKey())->and($fila->created_by)->toBe($this->organizadorA->id);
    });

    it('valida', function (array $cambios, string $campo) {
        $this->post(route('eventos.comites.store', $this->eventoA), datosDeComite($cambios))->assertSessionHasErrors($campo);

        expect(DB::table('comites_evento')->count())->toBe(0);
    })->with([
        'sin nombre' => [['nombre_comite' => ''], 'nombre_comite'],
        'nombre largo' => [['nombre_comite' => str_repeat('a', 101)], 'nombre_comite'],
        'descripción larga' => [['descripcion' => str_repeat('a', 256)], 'descripcion'],
    ]);

    it('el nombre no se repite en el evento y el mensaje distingue la papelera', function () {
        $this->post(route('eventos.comites.store', $this->eventoA), datosDeComite());
        $this->post(route('eventos.comites.store', $this->eventoA), datosDeComite(['nombre_comite' => 'logística']))
            ->assertSessionHasErrors(['nombre_comite' => 'Ya existe un comité con ese nombre en este evento.']);

        DB::table('comites_evento')->update(['deleted_at' => now()]);
        $this->post(route('eventos.comites.store', $this->eventoA), datosDeComite())
            ->assertSessionHasErrors(['nombre_comite' => 'Ya existe un comité con ese nombre en la papelera; restauralo en vez de crear otro.']);

        expect(DB::table('comites_evento')->count())->toBe(1);
    });

    it('en un evento terminado no se crea nada', function () {
        $mensaje = 'Los comités de un evento Cancelado son de solo lectura.';
        $this->get(route('eventos.comites.create', $this->cancelado))->assertSessionHas('error', $mensaje);
        $this->post(route('eventos.comites.store', $this->cancelado), datosDeComite())->assertSessionHas('error', $mensaje);
        $this->get(route('eventos.comites.index', $this->cancelado))->assertOk()->assertDontSee(route('eventos.comites.create', $this->cancelado), false);

        expect(DB::table('comites_evento')->count())->toBe(0);
    });

    it('los permisos y la organización se aplican', function () {
        $this->actingAs($this->registroA)->get(route('eventos.comites.create', $this->eventoA))->assertForbidden();
        $this->actingAs($this->registroA)->post(route('eventos.comites.store', $this->eventoA), datosDeComite())->assertForbidden();
        $this->actingAs($this->adminA)->get(route('eventos.comites.create', $this->eventoB))->assertNotFound();
        $this->actingAs($this->adminA)->post(route('eventos.comites.store', $this->eventoB), datosDeComite())->assertNotFound();

        expect(DB::table('comites_evento')->count())->toBe(0);
    });
});

/** Los nombres que trae la tabla, en su orden. */
function comitesListados(array $parametros = []): array
{
    return test()->get(route('eventos.comites.index', [test()->eventoA] + $parametros))->assertOk()->viewData('comites')->pluck('nombre_comite')->all();
}

describe('listado y detalle', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $de = ComiteEvento::factory()->deEvento($this->eventoA);
        $this->uno = $de->create(['nombre_comite' => 'Logística 100%', 'descripcion' => 'Sillas y sonido']);
        $de->create(['nombre_comite' => 'Alabanza', 'descripcion' => null]);
        $this->ajeno = ComiteEvento::factory()->deEvento($this->eventoB)->create(['nombre_comite' => 'De B']);
        ComiteEvento::factory()->deEvento($this->cancelado)->create(['nombre_comite' => 'De otro evento']);
        DB::table('comites_evento')->where('id_comite', $this->uno->getKey())->update(['created_at' => '2026-01-10 08:00']);
        $this->actingAs($this->adminA);
    });

    it('muestra los del evento, en el orden en que se crearon', function () {
        expect(comitesListados())->toBe(['Logística 100%', 'Alabanza']);
        assertEnLista($this->get(route('eventos.comites.index', $this->eventoA)), 'Sillas y sonido', 'Sin descripción')
            ->assertSee('Mostrando 1–2 de 2')->assertDontSee('De B')->assertDontSee('De otro evento');
        expect((new ComiteQuery)->paginar($this->eventoA, [])->total())->toBe(2);
    });

    it('ordena por id', function () {
        DB::enableQueryLog();
        comitesListados();

        expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `id_comite` asc');
    });

    it('busca en nombre y descripción, con comodines literales, sin salirse del evento', function (string $texto, array $esperados) {
        expect(comitesListados(['q' => $texto]))->toBe($esperados);
    })->with([
        'nombre' => ['alaban', ['Alabanza']],
        'descripción' => ['sonido', ['Logística 100%']],
        'porcentaje' => ['100%', ['Logística 100%']],
        'guion bajo' => ['_', []],
        'cero' => ['0', ['Logística 100%']],
        'de otro evento' => ['De ', []],
    ]);

    it('filtra por la fecha de creación, con los extremos incluidos', function () {
        expect(comitesListados(['desde' => '2026-01-10', 'hasta' => '2026-01-10']))->toBe(['Logística 100%'])
            ->and(comitesListados(['desde' => '2026-01-11']))->toBe(['Alabanza'])
            ->and(comitesListados(['hasta' => '2026-01-09']))->toBe([]);
    });

    it('pagina conservando los filtros, y la petición AJAX recibe solo la tabla', function () {
        $this->actingAs($this->superadmin);
        ComiteEvento::factory()->deEvento($this->eventoA)->count(10)->create();
        $this->actingAs($this->adminA);

        $pagina = $this->get(route('eventos.comites.index', [$this->eventoA, 'per_page' => 10, 'q' => 'a']))->viewData('comites');
        expect($pagina->url(2))->toContain('q=a')->toContain('per_page=10');

        $this->get(route('eventos.comites.index', $this->eventoA), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);
        $this->get(route('eventos.comites.index', [$this->eventoA, 'per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });

    it('el detalle muestra el comité y el evento lo enlaza', function () {
        $this->get(route('comites.show', $this->uno))->assertOk()->assertSee('Sillas y sonido')->assertSee('Retiro anual');
        $this->get(route('eventos.show', $this->eventoA))->assertSee(route('eventos.comites.index', $this->eventoA), false);
    });

    it('lo ven el Administrador y el Organizador; el resto y lo ajeno, no', function () {
        $this->actingAs($this->organizadorA)->get(route('eventos.comites.index', $this->eventoA))->assertOk();
        $this->actingAs($this->registroA)->get(route('eventos.comites.index', $this->eventoA))->assertForbidden();
        $this->actingAs($this->registroA)->get(route('comites.show', $this->uno))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('eventos.comites.index', $this->eventoB))->assertNotFound();
        $this->actingAs($this->adminA)->get(route('comites.show', $this->ajeno))->assertNotFound();
    });
});

describe('editar, eliminar y papelera', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->comite = ComiteEvento::factory()->deEvento($this->eventoA)->create(['nombre_comite' => 'Logística']);
        $this->otro = ComiteEvento::factory()->deEvento($this->eventoA)->create(['nombre_comite' => 'Alabanza']);
        $this->viejo = ComiteEvento::factory()->deEvento($this->cancelado)->create(['nombre_comite' => 'Viejo']);
        $this->ajeno = ComiteEvento::factory()->deEvento($this->eventoB)->create(['nombre_comite' => 'De B']);
        $this->actingAs($this->adminA);
    });

    it('edita conservando su nombre, sin poder tomar el de otro', function () {
        $this->get(route('comites.edit', $this->comite))->assertOk()->assertSee('value="Logística"', false);
        $this->put(route('comites.update', $this->comite), datosDeComite(['descripcion' => 'Nueva']))->assertSessionHas('ok', 'Comité «Logística» actualizado.');
        $this->put(route('comites.update', $this->comite), datosDeComite(['nombre_comite' => 'Alabanza']))->assertSessionHasErrors('nombre_comite');

        $fila = DB::table('comites_evento')->where('id_comite', $this->comite->getKey())->first();
        expect($fila->nombre_comite)->toBe('Logística')->and($fila->descripcion)->toBe('Nueva')->and($fila->updated_by)->toBe($this->adminA->id);
    });

    it('elimina con borrado suave, lo muestra en la papelera y lo restaura', function () {
        $this->get(route('comites.eliminar', $this->comite))->assertOk();
        $this->delete(route('comites.destroy', $this->comite))->assertSessionHas('ok');

        expect(DB::table('comites_evento')->where('id_comite', $this->comite->getKey())->value('deleted_by'))->toBe($this->adminA->id);
        $this->get(route('comites.show', $this->comite))->assertNotFound();
        assertEnLista($this->get(route('eventos.comites.papelera', $this->eventoA)), 'Logística')->assertSee('Mostrando 1–1 de 1');

        $this->post(route('comites.restaurar', $this->comite))->assertSessionHas('ok', 'Comité «Logística» restaurado.');
        $this->post(route('comites.restaurar', $this->comite))->assertSessionHas('aviso');
        expect(DB::table('comites_evento')->where('id_comite', $this->comite->getKey())->value('deleted_at'))->toBeNull();
    });

    it('la papelera filtra por la fecha de eliminación y ordena por id', function () {
        DB::table('comites_evento')->where('id_comite', $this->comite->getKey())->update(['deleted_at' => '2026-02-01 08:00']);
        DB::table('comites_evento')->where('id_comite', $this->otro->getKey())->update(['deleted_at' => '2026-03-01 08:00']);
        $nombres = fn (array $filtros = []) => $this->get(route('eventos.comites.papelera', [$this->eventoA] + $filtros))->assertOk()->viewData('comites')->pluck('nombre_comite')->all();

        DB::enableQueryLog();
        expect($nombres())->toBe(['Logística', 'Alabanza']);
        expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `id_comite` asc');
        expect($nombres(['desde' => '2026-03-01']))->toBe(['Alabanza'])->and($nombres(['q' => 'logi']))->toBe(['Logística']);
    });

    it('en un evento terminado no se edita, borra ni restaura', function () {
        $mensaje = 'Los comités de un evento Cancelado son de solo lectura.';
        $this->get(route('comites.edit', $this->viejo))->assertSessionHas('error', $mensaje);
        $this->put(route('comites.update', $this->viejo), datosDeComite())->assertSessionHas('error', $mensaje);
        $this->delete(route('comites.destroy', $this->viejo))->assertSessionHas('error', $mensaje);
        DB::table('comites_evento')->where('id_comite', $this->viejo->getKey())->update(['deleted_at' => now()]);
        $this->post(route('comites.restaurar', $this->viejo))->assertSessionHas('error', $mensaje);

        $fila = DB::table('comites_evento')->where('id_comite', $this->viejo->getKey())->first();
        expect($fila->nombre_comite)->toBe('Viejo')->and($fila->deleted_at)->not->toBeNull();
    });

    it('lo de otra organización es 404', function () {
        $this->get(route('comites.edit', $this->ajeno))->assertNotFound();
        $this->put(route('comites.update', $this->ajeno), datosDeComite())->assertNotFound();
        $this->delete(route('comites.destroy', $this->ajeno))->assertNotFound();
        $this->post(route('comites.restaurar', $this->ajeno))->assertNotFound();
        $this->get(route('eventos.comites.papelera', $this->eventoB))->assertNotFound();

        expect(DB::table('comites_evento')->where('id_comite', $this->ajeno->getKey())->value('deleted_at'))->toBeNull();
    });

    it('la papelera y restaurar son solo del Administrador; Registro no toca nada', function () {
        $this->delete(route('comites.destroy', $this->comite));

        $this->actingAs($this->organizadorA)->get(route('eventos.comites.papelera', $this->eventoA))->assertForbidden();
        $this->actingAs($this->organizadorA)->post(route('comites.restaurar', $this->comite))->assertForbidden();
        $this->actingAs($this->registroA)->get(route('comites.edit', $this->otro))->assertForbidden();
        $this->actingAs($this->registroA)->put(route('comites.update', $this->otro), datosDeComite(['nombre_comite' => 'X']))->assertForbidden();
        $this->actingAs($this->registroA)->delete(route('comites.destroy', $this->otro))->assertForbidden();
    });
});
