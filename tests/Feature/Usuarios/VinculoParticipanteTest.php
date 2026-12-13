<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * RF-M0-08 / RN-10: un usuario puede vincularse, uno a uno, con un participante de su misma organización.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->otroUsuario = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->ajeno = Participante::factory()->deOrganizacion($this->orgB)->create(['apellidos' => 'Ajena']);
    $this->actingAs($this->adminA);
});

function datosDeUsuarioVinculado(array $cambios = []): array
{
    return array_merge(['name' => 'Ana Paz', 'username' => 'ana.paz', 'password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1', 'roles' => ['Participante']], $cambios);
}

function vinculoDe(string $username): ?int
{
    return DB::table('users')->where('username', $username)->value('id_participante');
}

it('vincula al crear, lo muestra en el listado y se navega en los dos sentidos', function () {
    $this->post(route('usuarios.store'), datosDeUsuarioVinculado(['id_participante' => $this->ana->getKey()]))->assertSessionHas('ok');

    expect(vinculoDe('ana.paz'))->toBe($this->ana->getKey())
        ->and($this->ana->usuario->username)->toBe('ana.paz')
        ->and(User::where('username', 'ana.paz')->first()->participante->is($this->ana))->toBeTrue();
    assertEnLista($this->get(route('usuarios.index')), 'Participante: Ana Paz');
});

it('no vincula uno de otra organización, ni de la papelera, ni uno ya tomado', function () {
    $this->post(route('usuarios.store'), datosDeUsuarioVinculado(['id_participante' => $this->ajeno->getKey()]))
        ->assertSessionHasErrors(['id_participante' => 'Elegí un participante de tu organización.']);

    $this->put(route('usuarios.update', $this->otroUsuario), ['name' => 'X', 'roles' => ['Organizador'], 'id_participante' => $this->ana->getKey()])->assertSessionHas('ok');
    $this->post(route('usuarios.store'), datosDeUsuarioVinculado(['id_participante' => $this->ana->getKey()]))
        ->assertSessionHasErrors(['id_participante' => 'Ese participante ya está vinculado a otro usuario.']);

    DB::table('participantes')->where('id_participante', $this->ana->getKey())->update(['deleted_at' => now()]);
    DB::table('users')->update(['id_participante' => null]);
    $this->post(route('usuarios.store'), datosDeUsuarioVinculado(['id_participante' => $this->ana->getKey()]))->assertSessionHasErrors('id_participante');

    expect(DB::table('users')->where('username', 'ana.paz')->exists())->toBeFalse();
});

it('el selector ofrece solo los libres de la organización, más el propio', function () {
    $luis = Participante::factory()->deOrganizacion($this->orgA)->create(['apellidos' => 'Mejía']);
    DB::table('users')->where('id', $this->otroUsuario->id)->update(['id_participante' => $luis->getKey()]);

    $nuevo = $this->get(route('usuarios.create'))->assertOk()->viewData('participantes');
    $suyo = $this->get(route('usuarios.edit', $this->otroUsuario))->assertOk()->viewData('participantes');

    expect($nuevo->keys()->all())->toBe([$this->ana->getKey()])
        ->and($suyo->keys()->sort()->values()->all())->toBe([$this->ana->getKey(), $luis->getKey()]);
});

it('en la API, omitir la clave conserva el vínculo y null lo quita', function () {
    DB::table('users')->where('id', $this->otroUsuario->id)->update(['id_participante' => $this->ana->getKey()]);
    Sanctum::actingAs($this->adminA);
    $url = '/api/usuarios/'.$this->otroUsuario->id;
    $datos = ['name' => 'X', 'roles' => ['Organizador']];

    $this->putJson($url, $datos)->assertOk()->assertJsonPath('data.id_participante', $this->ana->getKey());
    $this->putJson($url, $datos + ['id_participante' => $this->ajeno->getKey()])->assertUnprocessable();
    $this->putJson($url, $datos + ['id_participante' => null])->assertOk()->assertJsonPath('data.id_participante', null);
});

it('la base impide dos usuarios del mismo participante y un participante que no existe', function () {
    DB::table('users')->where('id', $this->adminA->id)->update(['id_participante' => $this->ana->getKey()]);

    expect(fn () => DB::table('users')->where('id', $this->otroUsuario->id)->update(['id_participante' => $this->ana->getKey()]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('users')->where('id', $this->otroUsuario->id)->update(['id_participante' => 999999]))->toThrow(QueryException::class);
});
