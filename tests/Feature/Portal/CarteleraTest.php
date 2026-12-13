<?php

use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\TipoEvento;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);

    $this->org = Organizacion::factory()->create(['nombre_organizacion' => 'Club Alfa', 'slug' => 'alfa']);
    $this->otra = Organizacion::factory()->create(['nombre_organizacion' => 'Club Beta', 'slug' => 'beta']);

    $this->evento = function (string $nombre, array $atributos = [], ?Organizacion $org = null): Evento {
        return Evento::factory()->deOrganizacion($org ?? $this->org)->create(['nombre_evento' => $nombre] + $atributos + ['id_estado_evento' => EstadoEvento::ABIERTO]);
    };
});

/** Un visitante: sin sesión. */
function visitante(): void
{
    Auth::forgetGuards();
}

test('cualquiera ve la cartelera con los eventos abiertos de esa organización y de ninguna otra', function () {
    ($this->evento)('Retiro abierto');
    ($this->evento)('Evento de Beta', org: $this->otra);
    visitante();

    $respuesta = $this->get('/org/alfa')->assertOk()->assertSee('Club Alfa')->assertDontSee('Evento de Beta');

    assertEnLista($respuesta, 'Retiro abierto');
});

test('solo se publican los eventos Abiertos, y los borrados no', function (int $estado) {
    ($this->evento)('Oculto por estado', ['id_estado_evento' => $estado]);
    ($this->evento)('Oculto por borrado')->delete();
    visitante();

    $this->get('/org/alfa')->assertOk()->assertDontSee('Oculto por estado')->assertDontSee('Oculto por borrado');
})->with([EstadoEvento::BORRADOR, EstadoEvento::CERRADO, EstadoEvento::FINALIZADO, EstadoEvento::CANCELADO]);

test('con sesión de otra organización se ve igual la del slug, no la propia', function () {
    ($this->evento)('Retiro de Alfa');
    ($this->evento)('Evento de Beta', org: $this->otra);

    $this->actingAs(User::factory()->deOrganizacion($this->otra)->create());

    $this->get('/org/alfa')->assertOk()->assertSee('Retiro de Alfa')->assertDontSee('Evento de Beta');
});

test('una organización suspendida, vencida, borrada o inexistente no tiene portal', function (Closure $romper) {
    $romper($this->org);
    visitante();

    $this->get('/org/alfa')->assertNotFound();
})->with([
    'suspendida' => [fn (Organizacion $o) => $o->update(['activa' => false])],
    'vencida' => [fn (Organizacion $o) => $o->update(['fecha_vencimiento' => now()->subDay()])],
    'en la papelera' => [fn (Organizacion $o) => $o->delete()],
    'con otro slug' => [fn (Organizacion $o) => DB::table('organizaciones')->where('id_organizacion', $o->id_organizacion)->update(['slug' => 'otro'])],
]);

test('la búsqueda filtra por nombre, toma los comodines literales y el 0 también busca', function () {
    ($this->evento)('Congreso 2026');
    ($this->evento)('Feria 100% local');
    ($this->evento)('Kermés');
    visitante();

    $this->get('/org/alfa?q=0')->assertSee('Congreso 2026')->assertDontSee('Kermés');
    $this->get('/org/alfa?q=%25')->assertSee('Feria 100% local')->assertDontSee('Kermés')->assertDontSee('Congreso 2026');
    $this->get('/org/alfa?q=_')->assertDontSee('Kermés');
});

test('el filtro de tipo filtra, y solo ofrece tipos con algo publicado', function () {
    $taller = TipoEvento::factory()->deOrganizacion($this->org)->create(['nombre_tipo_evento' => 'Taller']);
    $gala = TipoEvento::factory()->deOrganizacion($this->org)->create(['nombre_tipo_evento' => 'Gala interna']);
    ($this->evento)('Taller de pan', ['id_tipo_evento' => $taller->id_tipo_evento]);
    ($this->evento)('Retiro');
    ($this->evento)('Gala en borrador', ['id_tipo_evento' => $gala->id_tipo_evento, 'id_estado_evento' => EstadoEvento::BORRADOR]);
    visitante();

    $this->get('/org/alfa')->assertDontSee('Gala interna');

    $respuesta = $this->get('/org/alfa?tipo='.$taller->id_tipo_evento);
    assertEnLista($respuesta, 'Taller de pan');
    expect(regionDelListado($respuesta))->not->toContain('Retiro');
});

test('el orden es cronológico, con el id de desempate', function () {
    ($this->evento)('Uno');
    visitante();
    DB::enableQueryLog();

    $this->get('/org/alfa')->assertOk();

    expect(collect(DB::getQueryLog())->pluck('query')->first(fn ($sql) => str_contains($sql, 'from `eventos`') && str_contains($sql, 'order by')))
        ->toContain('order by `fecha_inicio` asc, `id_evento` asc');
});

test('pagina de 15 en 15 y conserva la búsqueda', function () {
    foreach (range(1, 16) as $numero) {
        ($this->evento)(sprintf('Jornada %02d', $numero), ['fecha_inicio' => now()->addDays($numero), 'fecha_fin' => now()->addDays($numero)->addHour()]);
    }
    visitante();

    $this->get('/org/alfa?q=Jornada')->assertSee('Mostrando 1–15 de 16')->assertDontSee('Jornada 16')->assertSee('q=Jornada&amp;page=2', false);
    $this->get('/org/alfa?q=Jornada&page=2')->assertSee('Jornada 16');
});

test('la petición del listado dinámico recibe solo la parcial, y un filtro inválido no rompe', function () {
    ($this->evento)('Retiro');
    visitante();

    $this->get('/org/alfa', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Retiro')->assertDontSee('<html', false);
    $this->get('/org/alfa?per_page=999', ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    $this->get('/org/alfa?per_page=999')->assertRedirect(route('portal.cartelera', 'alfa'));
});

test('el portal limita las peticiones por IP', function () {
    visitante();

    foreach (range(1, 120) as $vez) {
        $this->get('/org/alfa');
    }

    $this->get('/org/alfa')->assertTooManyRequests();
});

test('el inquilino del portal no queda fijado después de la petición', function () {
    visitante();
    $this->get('/org/alfa')->assertOk();

    expect(Inquilino::id())->toBeNull();
});
