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
