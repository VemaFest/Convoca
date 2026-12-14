<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de sedes de la organización (RF-M1-01, RF-M1-02). El aislamiento entre organizaciones se prueba
 * por URL (404, no 403).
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
    $this->salonA = Sede::factory()->deOrganizacion($this->orgA)->conCoordenadas()->create(['nombre_sede' => 'Salón central', 'direccion' => 'Barrio El Centro']);
    $this->salonB = Sede::factory()->deOrganizacion($this->orgB)->create(['nombre_sede' => 'Salón de B']);
    Auth::forgetGuards();
});

function sedeValida(array $cambios = []): array
{
    return array_merge(['nombre_sede' => 'Auditorio', 'direccion' => 'Col. Miraflores', 'latitud' => '14.0723', 'longitud' => '-87.1921'], $cambios);
}

function filaDeSede(string $nombre): ?object
{
    return DB::table('sedes')->where('nombre_sede', $nombre)->first();
}

describe('crear', function () {
    it('el Administrador y el Organizador ven el formulario; los demás roles, no', function (string $propiedad, int $estado) {
        $this->actingAs($this->{$propiedad})->get(route('sedes.create'))->assertStatus($estado);
    })->with([['adminA', 200], ['organizadorA', 200], ['registroA', 403], ['participanteA', 403]]);

    it('un rol sin permiso tampoco crea enviando el formulario', function () {
        $this->actingAs($this->registroA)->post(route('sedes.store'), sedeValida())->assertForbidden();

        expect(filaDeSede('Auditorio'))->toBeNull();
    });

    it('el Superadministrador sin organización en la que actuar es invitado a entrar a una', function () {
        $this->actingAs($this->superadmin)->get(route('sedes.create'))->assertRedirect(route('organizaciones.index'));
    });

    it('crea la sede en la organización del usuario, aunque la petición mande otra', function () {
        $this->actingAs($this->organizadorA)
            ->post(route('sedes.store'), sedeValida(['id_organizacion' => $this->orgB->id_organizacion, 'created_by' => 999]))
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        $fila = filaDeSede('Auditorio');
        expect($fila->id_organizacion)->toBe($this->orgA->id_organizacion)
            ->and($fila->created_by)->toBe($this->organizadorA->id)
            ->and($fila->latitud)->toBe('14.072300')
            ->and($fila->longitud)->toBe('-87.192100');
    });

    it('sin coordenadas ni dirección también se crea', function () {
        $this->actingAs($this->adminA)
            ->post(route('sedes.store'), ['nombre_sede' => 'Por definir', 'direccion' => '', 'latitud' => '', 'longitud' => ''])
            ->assertSessionHasNoErrors();

        $fila = filaDeSede('Por definir');
        expect($fila->direccion)->toBeNull()->and($fila->latitud)->toBeNull()->and($fila->longitud)->toBeNull();
    });

    it('rechaza media coordenada, valores fuera de rango y la coma decimal, sin guardar nada', function (array $cambios, string $campo, string $mensaje) {
        $this->actingAs($this->adminA)->post(route('sedes.store'), sedeValida($cambios))
            ->assertSessionHasErrors([$campo => $mensaje]);

        expect(filaDeSede('Auditorio'))->toBeNull();
    })->with([
        'falta la longitud' => [['longitud' => ''], 'longitud', 'Poné también la longitud, o dejá las dos coordenadas vacías.'],
        'falta la latitud' => [['latitud' => ''], 'latitud', 'Poné también la latitud, o dejá las dos coordenadas vacías.'],
        'latitud alta' => [['latitud' => '90.000001'], 'latitud', 'La latitud va entre -90 y 90.'],
        'longitud baja' => [['longitud' => '-180.5'], 'longitud', 'La longitud va entre -180 y 180.'],
        'coma decimal' => [['latitud' => '14,07'], 'latitud', 'La latitud es un número con punto decimal, por ejemplo 14.081700.'],
    ]);

    it('el nombre repetido se rechaza y el mensaje distingue la papelera', function () {
        $this->actingAs($this->adminA)->post(route('sedes.store'), sedeValida(['nombre_sede' => 'Salón central']))
            ->assertSessionHasErrors(['nombre_sede' => 'Ya existe una sede con ese nombre en tu organización.']);

        Inquilino::como($this->orgA, fn () => $this->salonA->delete());

        $this->post(route('sedes.store'), sedeValida(['nombre_sede' => 'Salón central']))
            ->assertSessionHasErrors(['nombre_sede' => 'Ya existe una sede con ese nombre en la papelera; restaurala en vez de crear otra.']);
    });

    it('el nombre de una sede de otra organización se puede usar', function () {
        $this->actingAs($this->adminA)->post(route('sedes.store'), sedeValida(['nombre_sede' => 'Salón de B']))->assertSessionHasNoErrors();

        expect(DB::table('sedes')->where('nombre_sede', 'Salón de B')->count())->toBe(2);
    });
});

/**
 * Crea una sede en la organización pedida sin perder el usuario con el que se venía navegando.
 */
function sedeEn(Organizacion $org, array $atributos, bool $conCoordenadas = false): Sede
{
    $actor = Auth::user();
    test()->actingAs(test()->superadmin);
    $fabrica = Sede::factory()->deOrganizacion($org);
    $sede = ($conCoordenadas ? $fabrica->conCoordenadas() : $fabrica)->create($atributos);
    $actor ? test()->actingAs($actor) : Auth::forgetGuards();

    return $sede;
}

/**
 * @return array<int, string> los nombres que trae la tabla de un listado, en orden
 */
function nombresEnLista(string $url): array
{
    return test()->get($url)->assertOk()->viewData('sedes')->pluck('nombre_sede')->all();
}

describe('listado', function () {
    beforeEach(function () {
        sedeEn($this->orgA, ['nombre_sede' => 'Anexo Norte', 'direccion' => 'Avenida Real']);
        $this->actingAs($this->adminA);
    });

    it('muestra solo las sedes de la organización', function () {
        $this->get(route('sedes.index'))->assertOk()->assertSee('Salón central')->assertSee('Anexo Norte')->assertDontSee('Salón de B');
    });

    it('busca por nombre y por dirección, sin salirse de la organización', function (string $texto, string $encontrada, string $ausente) {
        $this->get(route('sedes.index', ['q' => $texto]))->assertSee($encontrada)->assertDontSee($ausente);
    })->with([['central', 'Salón central', 'Anexo Norte'], ['Avenida', 'Anexo Norte', 'Salón central'], ['Salón', 'Salón central', 'Salón de B']]);

    it('buscar «0» filtra, y los comodines se toman literales', function (string $texto) {
        $this->get(route('sedes.index', ['q' => $texto]))->assertSee('Ninguna sede coincide con la búsqueda');
    })->with(['0', '%', '_']);

    it('filtra por ubicación: con y sin coordenadas', function () {
        $this->get(route('sedes.index', ['coordenadas' => '1']))->assertSee('Salón central')->assertDontSee('Anexo Norte');
        $this->get(route('sedes.index', ['coordenadas' => '0']))->assertSee('Anexo Norte')->assertDontSee('Salón central');
    });

    it('la petición AJAX devuelve solo la tabla y un filtro inválido responde 422', function () {
        $this->get(route('sedes.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false)->assertSee('Salón central');
        $this->get(route('sedes.index', ['coordenadas' => '2']), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });

    it('pagina conservando los filtros y ordena por id', function () {
        foreach (range(1, 11) as $n) {
            sedeEn($this->orgA, ['nombre_sede' => "Aula $n", 'direccion' => null]);
        }

        DB::enableQueryLog();
        $this->get(route('sedes.index', ['q' => 'Aula', 'per_page' => 10]))->assertSee('de 11')->assertSee('q=Aula', false);
        expect(collect(DB::getQueryLog())->pluck('query')->contains(fn ($sql) => str_contains($sql, 'from `sedes`') && str_contains($sql, 'order by `id_sede` asc')))->toBeTrue();
    });

    it('buscar y filtrar por ubicación a la vez exige las dos condiciones', function () {
        // «Salón» está en el nombre de la que tiene coordenadas: el filtro «sin coordenadas» tiene que excluirla igual.
        expect(nombresEnLista(route('sedes.index', ['q' => 'Salón', 'coordenadas' => '0'])))->toBe([])
            ->and(nombresEnLista(route('sedes.index', ['q' => 'Avenida', 'coordenadas' => '1'])))->toBe([]);
    });

    it('el menú ofrece Sedes a quien las gestiona y no a los demás', function (string $propiedad, bool $visible) {
        $respuesta = $this->actingAs($this->{$propiedad})->get(route('inicio'));

        $visible ? $respuesta->assertSee(route('sedes.index'), false) : $respuesta->assertDontSee(route('sedes.index'), false);
    })->with([['adminA', true], ['organizadorA', true], ['registroA', false], ['participanteA', false]]);
});

describe('detalle y mapa (RF-M1-03)', function () {
    it('muestra las coordenadas como texto y el enlace a OpenStreetMap en pestaña nueva', function () {
        $this->actingAs($this->organizadorA)->get(route('sedes.show', $this->salonA))->assertOk()
            ->assertSee('14.081700, -87.206800')
            ->assertSee('href="https://www.openstreetmap.org/?mlat=14.081700&amp;mlon=-87.206800#map=17/14.081700/-87.206800" class="btn-link" target="_blank" rel="noopener"', false);
    });

    it('sin coordenadas no hay enlace', function () {
        $sede = sedeEn($this->orgA, ['nombre_sede' => 'Sin mapa']);

        $this->actingAs($this->adminA)->get(route('sedes.show', $sede))->assertOk()
            ->assertSee('Sin coordenadas')->assertDontSee('openstreetmap', false);
    });

    it('la coordenada cero cuenta como coordenada', function () {
        $sede = sedeEn($this->orgA, ['nombre_sede' => 'Ecuador', 'latitud' => '0', 'longitud' => '0']);

        expect($sede->urlDelMapa())->toContain('mlat=0.000000&mlon=0.000000');
    });

    it('la sede de otra organización da 404 y un rol sin permiso, 403', function () {
        $this->actingAs($this->adminA)->get(route('sedes.show', $this->salonB))->assertNotFound();
        $this->actingAs($this->registroA)->get(route('sedes.show', $this->salonA))->assertForbidden();
        $this->actingAs($this->registroA)->get(route('sedes.index'))->assertForbidden();
    });
});

describe('editar', function () {
    it('el Organizador edita y queda como último editor', function () {
        $this->actingAs($this->organizadorA);

        $this->get(route('sedes.edit', $this->salonA))->assertOk()->assertSee('value="14.081700"', false);
        $this->put(route('sedes.update', $this->salonA), sedeValida(['nombre_sede' => 'Salón renovado']))->assertRedirect(route('sedes.show', $this->salonA));

        $fila = filaDeSede('Salón renovado');
        expect($fila->id_sede)->toBe($this->salonA->id_sede)->and($fila->updated_by)->toBe($this->organizadorA->id);
    });

    it('guardar sin cambiar el nombre no choca consigo misma', function () {
        $this->actingAs($this->adminA)->put(route('sedes.update', $this->salonA), sedeValida(['nombre_sede' => 'Salón central']))
            ->assertSessionHasNoErrors();
    });

    it('se pueden quitar las dos coordenadas a la vez, nunca una sola', function () {
        $this->actingAs($this->adminA);

        $this->put(route('sedes.update', $this->salonA), sedeValida(['nombre_sede' => 'Salón central', 'longitud' => '']))->assertSessionHasErrors('longitud');
        expect(filaDeSede('Salón central')->longitud)->toBe('-87.206800');

        $this->put(route('sedes.update', $this->salonA), sedeValida(['nombre_sede' => 'Salón central', 'latitud' => '', 'longitud' => '']))->assertSessionHasNoErrors();
        $fila = filaDeSede('Salón central');
        expect($fila->latitud)->toBeNull()->and($fila->longitud)->toBeNull();
    });

    it('no toma el nombre de otra sede de la organización', function () {
        sedeEn($this->orgA, ['nombre_sede' => 'Anexo']);

        $this->actingAs($this->adminA)->put(route('sedes.update', $this->salonA), sedeValida(['nombre_sede' => 'Anexo']))
            ->assertSessionHasErrors('nombre_sede');
    });

    it('la sede de otra organización da 404 y no cambia; un rol sin permiso, 403', function () {
        $this->actingAs($this->adminA);
        $this->get(route('sedes.edit', $this->salonB))->assertNotFound();
        $this->put(route('sedes.update', $this->salonB), sedeValida())->assertNotFound();

        $this->actingAs($this->registroA)->put(route('sedes.update', $this->salonA), sedeValida())->assertForbidden();

        expect(filaDeSede('Salón de B')->updated_by)->toBeNull()->and(filaDeSede('Auditorio'))->toBeNull();
    });
});

describe('borrado suave y papelera', function () {
    it('el Administrador elimina: pasa a la papelera y queda quién la borró', function () {
        $this->actingAs($this->adminA);

        $this->get(route('sedes.eliminar', $this->salonA))->assertOk()->assertSee('¿Eliminar «Salón central»?');
        $this->delete(route('sedes.destroy', $this->salonA))->assertRedirect(route('sedes.index'))->assertSessionHas('ok');

        $fila = filaDeSede('Salón central');
        expect($fila->deleted_at)->not->toBeNull()->and($fila->deleted_by)->toBe($this->adminA->id);
        $this->get(route('sedes.show', $this->salonA))->assertNotFound();
        $this->get(route('sedes.papelera'))->assertOk()->assertSee('Salón central')->assertDontSee('Salón de B');
    });

    it('restaurar la devuelve al listado; restaurar una activa solo avisa', function () {
        $this->actingAs($this->adminA)->delete(route('sedes.destroy', $this->salonA));

        $this->post(route('sedes.restaurar', $this->salonA))->assertRedirect(route('sedes.index'))->assertSessionHas('ok');
        expect(filaDeSede('Salón central')->deleted_at)->toBeNull()->and(filaDeSede('Salón central')->deleted_by)->toBeNull();

        $this->post(route('sedes.restaurar', $this->salonA))->assertSessionHas('aviso');
    });

    it('el Organizador no elimina, ni ve la papelera, ni restaura (nota 1 de la matriz)', function () {
        $this->actingAs($this->organizadorA);

        $this->get(route('sedes.eliminar', $this->salonA))->assertForbidden();
        $this->delete(route('sedes.destroy', $this->salonA))->assertForbidden();
        $this->get(route('sedes.papelera'))->assertForbidden();
        $this->post(route('sedes.restaurar', $this->salonA))->assertForbidden();
        $this->get(route('sedes.index'))->assertDontSee(route('sedes.papelera'), false)->assertDontSee('/eliminar', false);

        expect(filaDeSede('Salón central')->deleted_at)->toBeNull();
    });

    it('la sede de otra organización no se elimina ni se restaura: 404', function () {
        $this->actingAs($this->adminA);

        $this->get(route('sedes.eliminar', $this->salonB))->assertNotFound();
        $this->delete(route('sedes.destroy', $this->salonB))->assertNotFound();
        $this->post(route('sedes.restaurar', $this->salonB))->assertNotFound();

        expect(filaDeSede('Salón de B')->deleted_at)->toBeNull();
    });

    it('la papelera ordena por id', function () {
        // Con la papelera vacía `paginate()` solo cuenta y no llega a lanzar la consulta con el orden.
        $this->actingAs($this->adminA)->delete(route('sedes.destroy', $this->salonA));
        DB::enableQueryLog();
        $this->get(route('sedes.papelera'));

        // Inspeccionando el SQL: MySQL devuelve en orden de llave primaria también sin el orderBy (CLAUDE.md §3.7).
        expect(collect(DB::getQueryLog())->pluck('query')->contains(fn ($sql) => str_contains($sql, 'from `sedes`') && str_contains($sql, '`deleted_at` is not null') && str_contains($sql, 'order by `id_sede` asc')))->toBeTrue();
    });

    it('la papelera busca y filtra por fecha de eliminación, no de creación', function () {
        $this->actingAs($this->adminA)->delete(route('sedes.destroy', $this->salonA));
        DB::table('sedes')->where('id_sede', $this->salonA->getKey())->update(['created_at' => '2020-01-01 10:00:00', 'deleted_at' => '2026-03-10 10:00:00']);

        // Se miran los datos de la tabla y no el texto de la página: el flash de «enviada a la papelera» nombra la sede.
        expect(nombresEnLista(route('sedes.papelera', ['desde' => '2026-03-10', 'hasta' => '2026-03-10'])))->toBe(['Salón central'])
            ->and(nombresEnLista(route('sedes.papelera', ['desde' => '2026-03-11'])))->toBe([]);
        $this->get(route('sedes.papelera', ['q' => 'no existe']))->assertSee('Ninguna sede de la papelera coincide');
    });
});
