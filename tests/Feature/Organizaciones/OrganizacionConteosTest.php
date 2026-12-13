<?php

use App\Enums\Rol;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * RF-M0-06: el listado de organizaciones cuenta eventos y participantes, y señala las que superan su plan.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create(['nombre_organizacion' => 'Alfa']);
    $this->orgB = Organizacion::factory()->create(['nombre_organizacion' => 'Beta']);
    $this->orgA->plan->update(['max_eventos' => 1, 'max_participantes' => 2]);
    $this->orgB->plan->update(['max_eventos' => null, 'max_participantes' => null]);
    Evento::factory()->deOrganizacion($this->orgA)->count(2)->create();
    Participante::factory()->deOrganizacion($this->orgA)->count(3)->create();
    Evento::factory()->deOrganizacion($this->orgB)->create();
    // Lo de la papelera no cuenta.
    DB::table('participantes')->where('id_participante', Participante::factory()->deOrganizacion($this->orgB)->create()->getKey())->update(['deleted_at' => now()]);
});

/** @return array<string, array<int, mixed>> */
function conteosListados(): array
{
    return test()->get(route('organizaciones.index'))->assertOk()->viewData('organizaciones')
        ->mapWithKeys(fn (Organizacion $o) => [$o->nombre_organizacion => [$o->eventos_count, $o->participantes_count, $o->limitesSuperados()]])->all();
}

it('cuenta lo de cada organización, aunque se esté actuando dentro de una', function () {
    $esperado = ['Alfa' => [2, 3, ['eventos', 'participantes']], 'Beta' => [1, 0, []]];

    expect(conteosListados())->toBe($esperado);
    $this->post(route('inquilino.entrar', $this->orgB));
    expect(conteosListados())->toBe($esperado);
    assertEnLista($this->get(route('organizaciones.index')), 'Supera el límite de eventos y participantes', '2 de 1', '0 de ∞');
});

it('estar justo en el límite no es superarlo', function () {
    $this->orgA->plan->update(['max_eventos' => 2, 'max_participantes' => 3]);

    expect(conteosListados()['Alfa'][2])->toBe([]);
});

it('la API los da en el listado', function () {
    Sanctum::actingAs($this->superadmin);

    $this->getJson('/api/organizaciones')->assertOk()
        ->assertJsonPath('data.0.eventos', 2)->assertJsonPath('data.0.participantes', 3)->assertJsonPath('data.0.limites_superados', ['eventos', 'participantes']);
});
