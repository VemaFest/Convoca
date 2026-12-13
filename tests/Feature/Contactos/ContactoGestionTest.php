<?php

use App\Enums\Rol;
use App\Models\ContactoEmergencia;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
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
    $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->luis = Participante::factory()->deOrganizacion($this->orgA)->create();
    $this->ajeno = Participante::factory()->deOrganizacion($this->orgB)->create();
    $this->rosa = ContactoEmergencia::factory()->deParticipante($this->ana)->create(['nombre_contacto' => 'Rosa Paz', 'parentesco' => 'Madre', 'telefono' => '9000-1111']);
    $this->deLuis = ContactoEmergencia::factory()->deParticipante($this->luis)->create(['nombre_contacto' => 'Carmen de Luis']);
    $this->deB = ContactoEmergencia::factory()->deParticipante($this->ajeno)->create(['nombre_contacto' => 'Ajeno SA']);
    $this->actingAs($this->organizadorA);
});

function datosDeContacto(array $cambios = []): array
{
    return array_merge(['nombre_contacto' => 'Pedro Paz', 'parentesco' => 'Padre', 'telefono' => '9000-2222'], $cambios);
}

describe('crear y editar', function () {
    it('guarda el contacto en el participante de la URL', function () {
        $this->post(route('participantes.contactos.store', $this->ana), datosDeContacto(['id_participante' => $this->ajeno->getKey()]))
            ->assertSessionHas('ok', 'Contacto «Pedro Paz» agregado.');

        $fila = DB::table('contactos_emergencia')->where('nombre_contacto', 'Pedro Paz')->first();
        expect($fila->id_participante)->toBe($this->ana->getKey())->and($fila->created_by)->toBe($this->organizadorA->id);
    });

    it('valida', function (array $cambios, string $campo) {
        $this->post(route('participantes.contactos.store', $this->ana), datosDeContacto($cambios))->assertSessionHasErrors($campo);

        expect(DB::table('contactos_emergencia')->count())->toBe(3);
    })->with([
        'sin nombre' => [['nombre_contacto' => ''], 'nombre_contacto'],
        'nombre largo' => [['nombre_contacto' => str_repeat('a', 151)], 'nombre_contacto'],
        'sin teléfono' => [['telefono' => ''], 'telefono'],
        'teléfono largo' => [['telefono' => str_repeat('1', 21)], 'telefono'],
        'parentesco largo' => [['parentesco' => str_repeat('a', 51)], 'parentesco'],
    ]);

    it('actualiza, sin parentesco si se deja vacío', function () {
        $this->put(route('participantes.contactos.update', [$this->ana, $this->rosa]), datosDeContacto(['parentesco' => '']))->assertSessionHas('ok');

        expect($this->rosa->fresh()->only(['nombre_contacto', 'parentesco']))->toBe(['nombre_contacto' => 'Pedro Paz', 'parentesco' => null]);
    });
});

describe('listado', function () {
    it('muestra solo los de ese participante y busca por nombre, parentesco o teléfono', function (string $q) {
        ContactoEmergencia::factory()->deParticipante($this->ana)->create(['nombre_contacto' => 'Otro', 'parentesco' => 'Tío', 'telefono' => '8888-0000']);
        $url = route('participantes.contactos.index', $this->ana);

        assertEnLista($this->get($url), 'Rosa Paz', 'Otro')->assertDontSee('Carmen de Luis');
        expect($this->get($url.'?q='.urlencode($q))->assertOk()->viewData('contactos')->pluck('nombre_contacto')->all())->toBe(['Rosa Paz']);
    })->with(['Rosa', 'Madre', '9000-11']);

    it('filtra por fecha de registro y ordena por id', function () {
        DB::table('contactos_emergencia')->where('id_contacto', $this->rosa->getKey())->update(['created_at' => '2026-01-05 10:00']);
        $url = route('participantes.contactos.index', $this->ana);

        expect($this->get($url.'?desde=2026-01-05&hasta=2026-01-05')->viewData('contactos')->total())->toBe(1)
            ->and($this->get($url.'?desde=2026-01-06')->viewData('contactos')->total())->toBe(0);

        DB::enableQueryLog();
        $this->get($url);
        expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('order by `id_contacto` asc');
    });

    it('la petición AJAX devuelve solo la tabla', function () {
        $this->get(route('participantes.contactos.index', $this->ana), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Rosa Paz')->assertDontSee('data-list-form', false);
    });
});

describe('eliminar, papelera y permisos', function () {
    it('el Organizador elimina; la papelera y restaurar son del Administrador', function () {
        $this->delete(route('participantes.contactos.destroy', [$this->ana, $this->rosa]))->assertSessionHas('ok');
        expect(DB::table('contactos_emergencia')->where('id_contacto', $this->rosa->getKey())->value('deleted_by'))->toBe($this->organizadorA->id);
        $this->get(route('participantes.contactos.papelera', $this->ana))->assertForbidden();
        $this->post(route('participantes.contactos.restaurar', [$this->ana, $this->rosa->getKey()]))->assertForbidden();

        $this->actingAs($this->adminA);
        assertEnLista($this->get(route('participantes.contactos.papelera', $this->ana)), 'Rosa Paz');
        $this->post(route('participantes.contactos.restaurar', [$this->ana, $this->rosa->getKey()]))->assertSessionHas('ok');
        expect($this->rosa->fresh()->trashed())->toBeFalse();
        $this->post(route('participantes.contactos.restaurar', [$this->ana, $this->rosa->getKey()]))->assertSessionHas('aviso');
    });

    it('Registro de entrada no ve ni toca contactos (RNF-32)', function () {
        $this->actingAs($this->registroA);

        $this->get(route('participantes.contactos.index', $this->ana))->assertForbidden();
        $this->get(route('participantes.contactos.create', $this->ana))->assertForbidden();
        $this->post(route('participantes.contactos.store', $this->ana), datosDeContacto())->assertForbidden();
        $this->get(route('participantes.contactos.edit', [$this->ana, $this->rosa]))->assertForbidden();
        $this->put(route('participantes.contactos.update', [$this->ana, $this->rosa]), datosDeContacto())->assertForbidden();
        $this->get(route('participantes.contactos.eliminar', [$this->ana, $this->rosa]))->assertForbidden();
        $this->delete(route('participantes.contactos.destroy', [$this->ana, $this->rosa]))->assertForbidden();
        expect($this->rosa->fresh()->only(['nombre_contacto', 'deleted_at']))->toBe(['nombre_contacto' => 'Rosa Paz', 'deleted_at' => null]);
    });

    it('lo de otro participante u otra organización es 404', function () {
        $this->get(route('participantes.contactos.index', $this->ajeno))->assertNotFound();
        $this->post(route('participantes.contactos.store', $this->ajeno), datosDeContacto())->assertNotFound();
        $this->get(route('participantes.contactos.edit', [$this->ana, $this->deLuis]))->assertNotFound();
        $this->put(route('participantes.contactos.update', [$this->ana, $this->deB]), datosDeContacto())->assertNotFound();
        $this->delete(route('participantes.contactos.destroy', [$this->ana, $this->deLuis]))->assertNotFound();
        expect(DB::table('contactos_emergencia')->whereNull('deleted_at')->count())->toBe(3);
    });

    it('el detalle del participante enlaza sus contactos', function () {
        $this->get(route('participantes.show', $this->ana))->assertSee(route('participantes.contactos.index', $this->ana), false);
    });
});
