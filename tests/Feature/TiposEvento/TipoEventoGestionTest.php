<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\TipoEvento;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de tipos de evento de la organización (RF-M0-09): listado con búsqueda, filtros y paginación,
 * crear, editar, eliminar y papelera. El aislamiento entre organizaciones se prueba por URL (404, no 403).
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create(['nombre_organizacion' => 'Org A', 'slug' => 'org-a']);
    $this->orgB = Organizacion::factory()->create(['nombre_organizacion' => 'Org B', 'slug' => 'org-b']);
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->participanteA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Participante)->create();
    $this->adminB = User::factory()->deOrganizacion($this->orgB)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->retiroA = TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Retiro']);
    $this->retiroB = TipoEvento::factory()->deOrganizacion($this->orgB)->create(['nombre_tipo_evento' => 'Retiro de B']);
    Auth::forgetGuards();
});

function tipoA(string $nombre, ?Organizacion $org = null): TipoEvento
{
    $org ??= test()->orgA;
    $actor = Auth::user();
    test()->actingAs(test()->superadmin);
    $tipo = TipoEvento::factory()->deOrganizacion($org)->create(['nombre_tipo_evento' => $nombre]);
    $actor ? test()->actingAs($actor) : Auth::forgetGuards();

    return $tipo;
}

describe('acceso', function () {
    it('un visitante va al login', function () {
        $this->get(route('tipos-evento.index'))->assertRedirect(route('login'));
    });

    it('el Superadministrador sin organización en la que actuar es invitado a entrar a una', function () {
        $this->actingAs($this->superadmin)->get(route('tipos-evento.index'))->assertRedirect(route('organizaciones.index'));
    });

    it('el Superadministrador actuando en A ve los tipos de A, y solo esos', function () {
        $this->actingAs($this->superadmin)->post(route('inquilino.entrar', $this->orgA));

        $this->get(route('tipos-evento.index'))->assertOk()->assertSee('Retiro')->assertDontSee('Retiro de B');
    });

    it('la matriz de roles: Administrador y Organizador entran; Registro de entrada y Participante, no', function (string $propiedad, int $estado) {
        $this->actingAs($this->{$propiedad})->get(route('tipos-evento.index'))->assertStatus($estado);
    })->with([
        ['adminA', 200],
        ['organizadorA', 200],
        ['registroA', 403],
        ['participanteA', 403],
    ]);

    it('el Organizador crea y edita, pero no elimina ni ve la papelera (nota 1 de la matriz)', function () {
        $this->actingAs($this->organizadorA);

        $this->get(route('tipos-evento.create'))->assertOk();
        $this->get(route('tipos-evento.edit', $this->retiroA))->assertOk();
        $this->get(route('tipos-evento.eliminar', $this->retiroA))->assertForbidden();
        $this->delete(route('tipos-evento.destroy', $this->retiroA))->assertForbidden();
        $this->get(route('tipos-evento.papelera'))->assertForbidden();
        $this->post(route('tipos-evento.restaurar', $this->retiroA))->assertForbidden();
        expect(TipoEvento::count())->toBe(1);
    });

    it('Registro de entrada y Participante no pueden nada', function (string $propiedad) {
        $this->actingAs($this->{$propiedad});

        $this->get(route('tipos-evento.create'))->assertForbidden();
        $this->post(route('tipos-evento.store'), ['nombre_tipo_evento' => 'Nuevo'])->assertForbidden();
        $this->put(route('tipos-evento.update', $this->retiroA), ['nombre_tipo_evento' => 'Otro'])->assertForbidden();
        $this->delete(route('tipos-evento.destroy', $this->retiroA))->assertForbidden();
        $this->get(route('tipos-evento.papelera'))->assertForbidden();
        expect(TipoEvento::count())->toBe(1)->and($this->retiroA->fresh()->nombre_tipo_evento)->toBe('Retiro');
    })->with(['registroA', 'participanteA']);
});

describe('listado', function () {
    beforeEach(function () {
        $this->actingAs($this->adminA);
    });

    it('muestra los tipos de la organización con su conteo, sin los de otra', function () {
        tipoA('Capacitación');

        $this->get(route('tipos-evento.index'))->assertOk()
            ->assertSee('Retiro')->assertSee('Capacitación')->assertDontSee('Retiro de B')
            ->assertSee('Mostrando 1–2 de 2');
    });

    it('la búsqueda filtra por nombre sin distinguir mayúsculas', function () {
        tipoA('Capacitación');

        $this->get(route('tipos-evento.index', ['q' => 'CAPACIT']))->assertSee('Capacitación')->assertDontSee('Retiro')->assertSee('Mostrando 1–1 de 1');
    });

    it('buscar «0» filtra: un texto que PHP considera falso sigue siendo un texto', function () {
        tipoA('Jornada 2026');

        $this->get(route('tipos-evento.index', ['q' => '0']))->assertSee('Jornada 2026')->assertDontSee('Retiro')->assertSee('Mostrando 1–1 de 1');
    });

    it('los comodines del LIKE se toman literales', function () {
        tipoA('100% fe');
        tipoA('Taller_uno');

        $this->get(route('tipos-evento.index', ['q' => '%']))->assertSee('100% fe')->assertDontSee('Retiro')->assertDontSee('Taller_uno');
        $this->get(route('tipos-evento.index', ['q' => '_']))->assertSee('Taller_uno')->assertDontSee('100% fe')->assertDontSee('Retiro');
    });

    it('el rango de fechas filtra por la de creación, con los dos extremos incluidos', function () {
        $viejo = tipoA('Viejo');
        $medio = tipoA('Medio');
        $nuevo = tipoA('Nuevo');
        DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $viejo->getKey())->update(['created_at' => '2026-01-10 08:00:00']);
        DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $medio->getKey())->update(['created_at' => '2026-02-15 23:59:59']);
        DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $nuevo->getKey())->update(['created_at' => '2026-03-20 00:00:00']);

        assertEnLista($this->get(route('tipos-evento.index', ['desde' => '2026-02-15', 'hasta' => '2026-03-20', 'q' => ''])), 'Nuevo')
            ->assertSee('Medio')->assertDontSee('Viejo')->assertSee('Mostrando 1–2 de 2');
        $this->get(route('tipos-evento.index', ['hasta' => '2026-01-10']))->assertSee('Viejo')->assertDontSee('Medio');
        assertEnLista($this->get(route('tipos-evento.index', ['desde' => '2026-03-20'])), 'Nuevo')->assertDontSee('Viejo');
    });

    it('una fecha final anterior a la inicial se rechaza', function () {
        $this->get(route('tipos-evento.index', ['desde' => '2026-03-01', 'hasta' => '2026-02-01']))->assertSessionHasErrors('hasta');
    });

    it('per_page limita las filas y la paginación conserva los filtros', function () {
        foreach (range(1, 12) as $n) {
            tipoA("Tipo $n");
        }

        $html = $this->get(route('tipos-evento.index', ['q' => 'Tipo', 'per_page' => 10]))->assertSee('Mostrando 1–10 de 12')->getContent();

        expect($html)->toContain('q=Tipo')->toContain('per_page=10');
        $this->get(route('tipos-evento.index', ['q' => 'Tipo', 'per_page' => 10, 'page' => 2]))->assertSee('Mostrando 11–12 de 12');
    });

    it('un per_page fuera de la lista se rechaza', function () {
        $this->get(route('tipos-evento.index', ['per_page' => 7]))->assertSessionHasErrors('per_page');
    });

    it('la consulta ordena por id para que la paginación sea estable', function () {
        DB::enableQueryLog();

        $this->get(route('tipos-evento.index', ['q' => 'e']));

        $listado = collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_contains($sql, 'from `catalogo_tipos_evento`') && str_contains($sql, 'limit'));
        expect($listado)->toContain('order by `id_tipo_evento` asc')->toContain('`id_organizacion` = ?');
    });

    it('una petición AJAX recibe solo la parcial, sin el layout', function () {
        $respuesta = $this->get(route('tipos-evento.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Retiro');

        expect($respuesta->getContent())->not->toContain('<html');
    });

    it('el contrato del listado: formulario, región con el mismo id y canal de avisos', function () {
        $html = $this->get(route('tipos-evento.index'))->getContent();

        expect($html)->toContain('data-list-form')->toContain('data-region="lista-tipos-evento"')
            ->toContain('data-list-region id="lista-tipos-evento"')->toContain('data-list-status');
    });

    it('sin resultados, el estado vacío ofrece limpiar; sin tipos, ofrece crear el primero', function () {
        $this->get(route('tipos-evento.index', ['q' => 'zzz']))->assertSee('Ningún tipo de evento coincide')->assertSee('Limpiar filtros');

        $this->actingAs($this->adminB);
        TipoEvento::query()->delete();
        assertEnLista($this->get(route('tipos-evento.index')), 'Nuevo tipo')->assertSee('Todavía no hay tipos de evento');
    });

    it('el enlace del menú aparece para quien puede gestionar tipos y no para quien no', function () {
        $this->get(route('inicio'))->assertSee(route('tipos-evento.index'), false);
        $this->actingAs($this->registroA)->get(route('inicio'))->assertDontSee(route('tipos-evento.index'), false);
        $this->actingAs($this->superadmin)->get(route('inicio'))->assertDontSee(route('tipos-evento.index'), false);
    });
});

describe('crear', function () {
    it('crea el tipo en la organización de quien lo crea y atribuye al actor', function (string $propiedad) {
        $actor = $this->{$propiedad};

        $this->actingAs($actor)->post(route('tipos-evento.store'), ['nombre_tipo_evento' => 'Convención'])
            ->assertRedirect(route('tipos-evento.index'))->assertSessionHas('ok');

        $tipo = TipoEvento::where('nombre_tipo_evento', 'Convención')->firstOrFail();
        expect($tipo->id_organizacion)->toBe($this->orgA->id_organizacion)->and($tipo->created_by)->toBe($actor->id);
    })->with(['adminA', 'organizadorA']);

    it('la petición no decide la organización ni la auditoría', function () {
        $this->actingAs($this->adminA)->post(route('tipos-evento.store'), [
            'nombre_tipo_evento' => 'Convención', 'id_organizacion' => $this->orgB->id_organizacion,
            'created_by' => 999, 'updated_by' => 999, 'deleted_at' => now()->toDateTimeString(),
        ]);

        $tipo = TipoEvento::where('nombre_tipo_evento', 'Convención')->firstOrFail();
        expect($tipo->id_organizacion)->toBe($this->orgA->id_organizacion)->and($tipo->created_by)->toBe($this->adminA->id)
            ->and($tipo->deleted_at)->toBeNull();
    });

    it('el nombre es obligatorio y de hasta 80 caracteres', function () {
        $this->actingAs($this->adminA);

        $this->post(route('tipos-evento.store'), ['nombre_tipo_evento' => ''])->assertSessionHasErrors('nombre_tipo_evento');
        $this->post(route('tipos-evento.store'), ['nombre_tipo_evento' => str_repeat('a', 81)])->assertSessionHasErrors('nombre_tipo_evento');
        $this->post(route('tipos-evento.store'), ['nombre_tipo_evento' => str_repeat('a', 80)])->assertSessionHasNoErrors();
    });

    it('el nombre es único dentro de la organización, sin distinguir mayúsculas', function () {
        $this->actingAs($this->adminA);

        $this->post(route('tipos-evento.store'), ['nombre_tipo_evento' => 'retiro'])->assertSessionHasErrors(['nombre_tipo_evento' => 'Ya existe un tipo de evento con ese nombre en tu organización.']);

        expect(TipoEvento::count())->toBe(1);
    });

    it('el mismo nombre en otra organización sí se permite', function () {
        $this->actingAs($this->adminB)->post(route('tipos-evento.store'), ['nombre_tipo_evento' => 'Retiro'])->assertSessionHasNoErrors();

        expect(TipoEvento::count())->toBe(2);
    });

    it('un nombre que está en la papelera se rechaza con el mensaje que dice qué hacer', function () {
        $this->actingAs($this->adminA);
        $this->delete(route('tipos-evento.destroy', $this->retiroA));

        $this->post(route('tipos-evento.store'), ['nombre_tipo_evento' => 'Retiro'])
            ->assertSessionHasErrors(['nombre_tipo_evento' => 'Ya existe un tipo de evento con ese nombre en la papelera; restauralo en vez de crear otro.']);
    });

    it('el formulario se muestra con su campo', function () {
        $this->actingAs($this->adminA)->get(route('tipos-evento.create'))->assertOk()->assertSee('Nuevo tipo de evento')->assertSee('name="nombre_tipo_evento"', false);
    });
});

describe('editar', function () {
    beforeEach(function () {
        $this->actingAs($this->adminA);
    });

    it('cambia el nombre y atribuye al actor en updated_by sin tocar created_by', function () {
        $creador = $this->retiroA->created_by;

        $this->actingAs($this->organizadorA)->put(route('tipos-evento.update', $this->retiroA), ['nombre_tipo_evento' => 'Retiro espiritual'])
            ->assertRedirect(route('tipos-evento.index'))->assertSessionHas('ok');

        $tipo = $this->retiroA->fresh();
        expect($tipo->nombre_tipo_evento)->toBe('Retiro espiritual')->and($tipo->updated_by)->toBe($this->organizadorA->id)->and($tipo->created_by)->toBe($creador);
    });

    it('guardar con su propio nombre no choca consigo mismo', function () {
        $this->put(route('tipos-evento.update', $this->retiroA), ['nombre_tipo_evento' => 'Retiro'])->assertSessionHasNoErrors();
    });

    it('no se puede renombrar al nombre de otro tipo de la organización, esté activo o en la papelera', function () {
        $otro = tipoA('Capacitación');
        $this->put(route('tipos-evento.update', $this->retiroA), ['nombre_tipo_evento' => 'Capacitación'])->assertSessionHasErrors('nombre_tipo_evento');

        $this->delete(route('tipos-evento.destroy', $otro));
        $this->put(route('tipos-evento.update', $this->retiroA), ['nombre_tipo_evento' => 'Capacitación'])
            ->assertSessionHasErrors(['nombre_tipo_evento' => 'Ya existe un tipo de evento con ese nombre en la papelera; restauralo en vez de crear otro.']);
        expect($this->retiroA->fresh()->nombre_tipo_evento)->toBe('Retiro');
    });

    it('la organización no se cambia por la petición', function () {
        $this->put(route('tipos-evento.update', $this->retiroA), ['nombre_tipo_evento' => 'Retiro renombrado', 'id_organizacion' => $this->orgB->id_organizacion])
            ->assertRedirect(route('tipos-evento.index'))->assertSessionHasNoErrors();

        $fila = DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $this->retiroA->getKey())->first();
        expect($fila->id_organizacion)->toBe($this->orgA->id_organizacion)->and($fila->nombre_tipo_evento)->toBe('Retiro renombrado');
    });

    it('el formulario trae el valor actual', function () {
        $this->get(route('tipos-evento.edit', $this->retiroA))->assertOk()->assertSee('value="Retiro"', false);
    });
});

describe('eliminar y papelera', function () {
    beforeEach(function () {
        $this->actingAs($this->adminA);
    });

    it('la página de confirmación explica que se puede restaurar', function () {
        $this->get(route('tipos-evento.eliminar', $this->retiroA))->assertOk()->assertSee('¿Eliminar «Retiro»?')->assertSee('podés restaurarlo');
    });

    it('eliminar manda el tipo a la papelera y registra quién lo hizo', function () {
        $this->delete(route('tipos-evento.destroy', $this->retiroA))->assertRedirect(route('tipos-evento.index'))->assertSessionHas('ok');

        $tipo = TipoEvento::withTrashed()->find($this->retiroA->getKey());
        expect($tipo->trashed())->toBeTrue()->and($tipo->deleted_by)->toBe($this->adminA->id)
            ->and(TipoEvento::count())->toBe(0);
        $this->get(route('inicio')); // consume el aviso flash, que nombra al tipo eliminado
        $this->get(route('tipos-evento.index'))->assertDontSee('Retiro');
    });

    it('la papelera lista solo los tipos borrados de la organización', function () {
        $this->delete(route('tipos-evento.destroy', $this->retiroA));
        tipoA('Sigue activo');

        assertEnLista($this->get(route('tipos-evento.papelera')), 'Retiro')->assertOk()->assertDontSee('Sigue activo')->assertDontSee('Retiro de B')->assertSee('Mostrando 1–1 de 1');
    });

    it('la papelera tiene su búsqueda y su rango de fechas de eliminación', function () {
        $uno = tipoA('Uno');
        $dos = tipoA('Dos');
        $this->delete(route('tipos-evento.destroy', $uno));
        $this->delete(route('tipos-evento.destroy', $dos));
        DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $uno->getKey())->update(['deleted_at' => '2026-01-05 10:00:00']);
        DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $dos->getKey())->update(['deleted_at' => '2026-02-05 10:00:00']);

        $this->get(route('inicio')); // consume el aviso flash de la eliminación
        $this->get(route('tipos-evento.papelera', ['q' => 'uno']))->assertSee('Uno')->assertDontSee('Dos');
        $this->get(route('tipos-evento.papelera', ['desde' => '2026-02-01']))->assertSee('Dos')->assertDontSee('Uno');
        $this->get(route('tipos-evento.papelera', ['hasta' => '2026-01-31']))->assertSee('Uno')->assertDontSee('Dos');
        $this->get(route('tipos-evento.papelera', ['q' => 'zzz']))->assertSee('Ningún tipo de evento de la papelera coincide');
    });

    it('la papelera vacía lo dice', function () {
        $this->get(route('tipos-evento.papelera'))->assertSee('La papelera está vacía');
    });

    it('restaurar devuelve el tipo al listado', function () {
        $this->delete(route('tipos-evento.destroy', $this->retiroA));

        $this->post(route('tipos-evento.restaurar', $this->retiroA))->assertRedirect(route('tipos-evento.index'))->assertSessionHas('ok');

        expect(TipoEvento::count())->toBe(1)->and(TipoEvento::find($this->retiroA->getKey())->deleted_at)->toBeNull();
    });

    it('restaurar uno que no está en la papelera avisa y no cambia nada', function () {
        $this->post(route('tipos-evento.restaurar', $this->retiroA))->assertRedirect(route('tipos-evento.index'))->assertSessionHas('aviso');
    });

    it('eliminar no toca a los demás tipos', function () {
        $otro = tipoA('Otro');

        $this->delete(route('tipos-evento.destroy', $this->retiroA));

        expect($otro->fresh()->trashed())->toBeFalse();
    });
});

describe('aislamiento por URL: lo de otra organización responde 404, no 403', function () {
    it('un Administrador de A no alcanza un tipo de B por ninguna ruta', function () {
        $this->actingAs($this->adminA);
        $id = $this->retiroB;

        $this->get(route('tipos-evento.edit', $id))->assertNotFound();
        $this->put(route('tipos-evento.update', $id), ['nombre_tipo_evento' => 'Robado'])->assertNotFound();
        $this->get(route('tipos-evento.eliminar', $id))->assertNotFound();
        $this->delete(route('tipos-evento.destroy', $id))->assertNotFound();
        $this->post(route('tipos-evento.restaurar', $id))->assertNotFound();

        $intacto = DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $id->getKey())->first();
        expect($intacto->nombre_tipo_evento)->toBe('Retiro de B')->and($intacto->deleted_at)->toBeNull();
    });

    it('tampoco uno de B que ya está en la papelera: no se puede restaurar desde A', function () {
        $this->actingAs($this->adminB)->delete(route('tipos-evento.destroy', $this->retiroB));

        $this->actingAs($this->adminA)->post(route('tipos-evento.restaurar', $this->retiroB))->assertNotFound();
        expect(TipoEvento::withTrashed()->withoutGlobalScopes()->find($this->retiroB->getKey())->trashed())->toBeTrue();
    });

    it('la papelera de A no muestra la de B', function () {
        $this->actingAs($this->adminB)->delete(route('tipos-evento.destroy', $this->retiroB));

        $this->actingAs($this->adminA)->get(route('inicio')); // consume el aviso flash
        $this->get(route('tipos-evento.papelera'))->assertDontSee('Retiro de B');
    });

    it('un id inexistente también es 404', function () {
        $this->actingAs($this->adminA)->get(route('tipos-evento.edit', 99999))->assertNotFound();
    });

    it('el Superadministrador actuando en A tampoco alcanza lo de B', function () {
        $this->actingAs($this->superadmin)->post(route('inquilino.entrar', $this->orgA));

        $this->get(route('tipos-evento.edit', $this->retiroB))->assertNotFound();
        $this->delete(route('tipos-evento.destroy', $this->retiroB))->assertNotFound();
    });

    it('el Superadministrador actuando en A crea y elimina dentro de A', function () {
        $this->actingAs($this->superadmin)->post(route('inquilino.entrar', $this->orgA));

        $this->post(route('tipos-evento.store'), ['nombre_tipo_evento' => 'Desde la plataforma']);
        $this->delete(route('tipos-evento.destroy', $this->retiroA));

        expect(TipoEvento::withTrashed()->withoutGlobalScopes()->where('nombre_tipo_evento', 'Desde la plataforma')->value('id_organizacion'))->toBe($this->orgA->id_organizacion)
            ->and($this->retiroA->fresh()?->trashed() ?? TipoEvento::withTrashed()->withoutGlobalScopes()->find($this->retiroA->getKey())->trashed())->toBeTrue();
    });

    it('ni un header ni un parámetro cambian la organización', function () {
        $this->actingAs($this->adminA)
            ->withHeaders(['X-Organizacion' => $this->orgB->id_organizacion, 'X-Inquilino' => $this->orgB->id_organizacion])
            ->get(route('tipos-evento.index', ['id_organizacion' => $this->orgB->id_organizacion, 'organizacion' => $this->orgB->slug]))
            ->assertOk()->assertSee('Retiro')->assertDontSee('Retiro de B');
    });
});
