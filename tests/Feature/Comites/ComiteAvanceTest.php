<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\TareaComite;
use App\Models\User;
use Database\Factories\TareaComiteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->travelTo('2027-03-10 23:30:00');
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        TareaComiteFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->registroA = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->create();
    $logistica = ComiteEvento::factory()->deEvento($this->evento)->create(['nombre_comite' => 'Logística 0']);
    $programa = ComiteEvento::factory()->deEvento($this->evento)->create(['nombre_comite' => 'Programa']);
    $borrado = ComiteEvento::factory()->deEvento($this->evento)->create(['nombre_comite' => 'Borrado']);
    $this->ajeno = Evento::factory()->deOrganizacion(Organizacion::factory()->create())->create();

    $de = TareaComite::factory()->deComite($logistica);
    $de->create(['fecha_limite' => '2027-03-09']);
    $de->create(['fecha_limite' => '2027-03-10']);
    $de->enEstado(EstadoTarea::EN_PROCESO)->create(['fecha_limite' => '2027-02-01']);
    $de->enEstado(EstadoTarea::COMPLETADA)->create(['fecha_limite' => '2027-02-01']);
    $de->enEstado(EstadoTarea::CANCELADA)->create(['fecha_limite' => '2027-02-01']);
    $de->create(['fecha_limite' => '2027-02-01'])->delete();
    TareaComite::factory()->deComite($programa)->create();
    $borrado->delete();

    $this->actingAs($this->adminA);
    $this->filas = fn (array $filtros = []) => $this->get(route('eventos.comites.avance', [$this->evento] + $filtros))->assertOk()->viewData('comites')
        ->map(fn (ComiteEvento $c) => [$c->nombre_comite, (int) $c->total, (int) $c->completadas, (int) $c->pendientes, (int) $c->vencidas])->all();
});

it('cuenta por comité las totales, completadas, pendientes y vencidas, sin la papelera', function () {
    expect(($this->filas)())->toBe([['Logística 0', 5, 1, 3, 2], ['Programa', 1, 0, 1, 0]]);

    $this->get(route('eventos.comites.avance', $this->evento))->assertSee('2 vencidas')->assertDontSee('Borrado');
    $this->get(route('eventos.comites.index', $this->evento))->assertSee(route('eventos.comites.avance', $this->evento), false);
});

it('busca por nombre y filtra los que tienen vencidas', function () {
    expect(array_column(($this->filas)(['q' => '0']), 0))->toBe(['Logística 0'])
        ->and(($this->filas)(['q' => '_']))->toBe([])
        ->and(array_column(($this->filas)(['vencidas' => 1]), 0))->toBe(['Logística 0']);
    $this->get(route('eventos.comites.avance', $this->evento), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);
});

it('ordena por id', function () {
    DB::enableQueryLog();
    ($this->filas)();

    expect(collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_contains($sql, 'from `comites_evento`') && str_contains($sql, 'as `total`')))
        ->toContain('order by `id_comite` asc');
});

it('es de quien gestiona comités, y lo ajeno no existe', function () {
    $this->actingAs($this->registroA)->get(route('eventos.comites.avance', $this->evento))->assertForbidden();
    $this->actingAs($this->adminA)->get(route('eventos.comites.avance', $this->ajeno))->assertNotFound();
});

it('lo entrega la API con los mismos números', function () {
    auth()->logout();
    Auth::forgetGuards();
    $url = "/api/eventos/{$this->evento->getKey()}/comites/avance";
    $this->getJson($url)->assertUnauthorized();

    Sanctum::actingAs($this->adminA);
    $this->getJson($url)->assertOk()->assertJsonPath('data.0.total', 5)->assertJsonPath('data.0.pendientes', 3)->assertJsonPath('data.0.vencidas', 2)->assertJsonCount(2, 'data');
    $this->getJson("/api/eventos/{$this->ajeno->getKey()}/comites/avance")->assertNotFound();
    Sanctum::actingAs($this->registroA);
    $this->getJson($url)->assertForbidden();
});
