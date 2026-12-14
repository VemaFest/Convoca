<?php

use App\Enums\Rol;
use App\Models\ActividadEvento;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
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
    $fechas = ['fecha_inicio' => '2027-03-10 08:00', 'fecha_fin' => '2027-03-11 18:00'];
    $this->eventoA = Evento::factory()->deOrganizacion($this->orgA)->create(['nombre_evento' => 'Retiro anual'] + $fechas);
    $this->eventoB = Evento::factory()->deOrganizacion($this->orgB)->create($fechas);
    $this->cancelado = Evento::factory()->deOrganizacion($this->orgA)->enEstado(EstadoEvento::CANCELADO)->create($fechas);
    $this->actingAs($this->organizadorA);
});

function datosDeActividad(array $cambios = []): array
{
    return array_merge(['titulo' => 'Apertura', 'expositor' => 'Pastora Ruiz', 'lugar' => 'Salón A', 'fecha_hora_inicio' => '2027-03-10T09:00', 'fecha_hora_fin' => '2027-03-10T10:00'], $cambios);
}

describe('crear', function () {
    it('guarda la actividad en el evento de la URL', function () {
        $this->post(route('eventos.actividades.store', $this->eventoA), datosDeActividad(['id_evento' => $this->eventoB->getKey()]))
            ->assertSessionHas('ok', 'Actividad «Apertura» agregada a la agenda.')->assertSessionMissing('aviso');

        $fila = DB::table('actividades_evento')->first();
        expect($fila->id_evento)->toBe($this->eventoA->getKey())
            ->and($fila->fecha_hora_inicio)->toBe('2027-03-10 09:00:00')
            ->and($fila->created_by)->toBe($this->organizadorA->id);
    });

    it('fuera de las fechas del evento se guarda y avisa', function () {
        $this->post(route('eventos.actividades.store', $this->eventoA), datosDeActividad(['fecha_hora_inicio' => '2027-03-09T20:00']))
            ->assertSessionHas('ok')->assertSessionHas('aviso', 'Ojo: la actividad queda fuera de las fechas del evento.');

        expect(DB::table('actividades_evento')->count())->toBe(1);
    });

    it('valida', function (array $cambios, string $campo) {
        $this->post(route('eventos.actividades.store', $this->eventoA), datosDeActividad($cambios))->assertSessionHasErrors($campo);

        expect(DB::table('actividades_evento')->count())->toBe(0);
    })->with([
        'sin título' => [['titulo' => ''], 'titulo'],
        'título largo' => [['titulo' => str_repeat('a', 151)], 'titulo'],
        'expositor largo' => [['expositor' => str_repeat('a', 151)], 'expositor'],
        'lugar largo' => [['lugar' => str_repeat('a', 101)], 'lugar'],
        'sin inicio' => [['fecha_hora_inicio' => ''], 'fecha_hora_inicio'],
        'sin fin' => [['fecha_hora_fin' => ''], 'fecha_hora_fin'],
        'fecha ilegible' => [['fecha_hora_inicio' => 'mañana'], 'fecha_hora_inicio'],
        'termina antes de empezar' => [['fecha_hora_fin' => '2027-03-10T08:59'], 'fecha_hora_fin'],
    ]);

    it('el formulario muestra las fechas del evento', function () {
        $this->get(route('eventos.actividades.create', $this->eventoA))->assertOk()->assertSee('El evento va del 10/03/2027 08:00');
    });

    it('en un evento terminado no se agrega nada (RN-35)', function () {
        $mensaje = 'La agenda de un evento Cancelado es de solo lectura.';
        $this->get(route('eventos.actividades.create', $this->cancelado))->assertSessionHas('error', $mensaje);
        $this->post(route('eventos.actividades.store', $this->cancelado), datosDeActividad())->assertSessionHas('error', $mensaje);
        $this->get(route('eventos.actividades.index', $this->cancelado))->assertOk()->assertDontSee(route('eventos.actividades.create', $this->cancelado), false);

        expect(DB::table('actividades_evento')->count())->toBe(0);
    });

    it('los permisos y la organización se aplican', function () {
        $this->actingAs($this->registroA)->get(route('eventos.actividades.create', $this->eventoA))->assertForbidden();
        $this->actingAs($this->registroA)->post(route('eventos.actividades.store', $this->eventoA), datosDeActividad())->assertForbidden();
        $this->actingAs($this->adminA)->get(route('eventos.actividades.create', $this->eventoB))->assertNotFound();
        $this->actingAs($this->adminA)->post(route('eventos.actividades.store', $this->eventoB), datosDeActividad())->assertNotFound();

        expect(DB::table('actividades_evento')->count())->toBe(0);
    });
});

/** Los títulos que trae la tabla, en su orden. */
function actividadesListadas(array $parametros = []): array
{
    return test()->get(route('eventos.actividades.index', [test()->eventoA] + $parametros))->assertOk()->viewData('actividades')->pluck('titulo')->all();
}

describe('listado', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $de = ActividadEvento::factory()->deEvento($this->eventoA);
        // Se crean desordenadas y con un empate: el orden no puede salir del id.
        $de->create(['titulo' => 'Clausura', 'fecha_hora_inicio' => '2027-03-11 16:00', 'fecha_hora_fin' => '2027-03-11 17:00', 'lugar' => 'Cancha', 'expositor' => null]);
        $de->create(['titulo' => 'Apertura 100%', 'fecha_hora_inicio' => '2027-03-10 09:00', 'fecha_hora_fin' => '2027-03-10 10:00', 'expositor' => 'Pastora Ruiz']);
        $de->create(['titulo' => 'Taller 0', 'fecha_hora_inicio' => '2027-03-10 09:00', 'fecha_hora_fin' => '2027-03-10 11:00', 'expositor' => null, 'lugar' => null]);
        ActividadEvento::factory()->deEvento($this->eventoB)->create(['titulo' => 'De B']);
        ActividadEvento::factory()->deEvento($this->cancelado)->create(['titulo' => 'De otro evento']);
        $this->actingAs($this->adminA);
    });

    it('muestra la agenda del evento en orden cronológico, con desempate por id', function () {
        expect(actividadesListadas())->toBe(['Apertura 100%', 'Taller 0', 'Clausura']);
        assertEnLista($this->get(route('eventos.actividades.index', $this->eventoA)), 'Pastora Ruiz', 'Cancha', '11/03/2027', '16:00', 'Sin definir')
            ->assertSee('Mostrando 1–3 de 3')->assertDontSee('De B')->assertDontSee('De otro evento')->assertDontSee('Fuera de las fechas');
    });

    it('marca lo que queda fuera de las fechas del evento', function () {
        DB::table('eventos')->where('id_evento', $this->eventoA->getKey())->update(['fecha_fin' => '2027-03-10 23:00']);

        assertEnLista($this->get(route('eventos.actividades.index', $this->eventoA)), 'Fuera de las fechas del evento');
    });

    it('busca en título, expositor y lugar, con comodines literales, sin salirse del evento', function (string $texto, array $esperados) {
        expect(actividadesListadas(['q' => $texto]))->toBe($esperados);
    })->with([
        'título' => ['claus', ['Clausura']],
        'expositor' => ['ruiz', ['Apertura 100%']],
        'lugar' => ['cancha', ['Clausura']],
        'porcentaje' => ['100%', ['Apertura 100%']],
        'guion bajo' => ['_', []],
        'cero' => ['0', ['Apertura 100%', 'Taller 0']],
        'de otro evento' => ['De ', []],
    ]);

    it('filtra por el día en que empieza, con los extremos incluidos', function (array $rango, array $esperados) {
        expect(actividadesListadas($rango))->toBe($esperados);
    })->with([
        'un día' => [['desde' => '2027-03-11', 'hasta' => '2027-03-11'], ['Clausura']],
        'solo desde' => [['desde' => '2027-03-11'], ['Clausura']],
        'solo hasta' => [['hasta' => '2027-03-10'], ['Apertura 100%', 'Taller 0']],
    ]);

    it('pagina conservando los filtros, y la petición AJAX recibe solo la tabla', function () {
        $this->actingAs($this->superadmin);
        ActividadEvento::factory()->deEvento($this->eventoA)->count(9)->create(['titulo' => 'Serie']);
        $this->actingAs($this->adminA);

        $pagina = $this->get(route('eventos.actividades.index', [$this->eventoA, 'per_page' => 10, 'q' => 'r']))->viewData('actividades');
        expect($pagina->total())->toBe(12)->and($pagina->url(2))->toContain('q=r')->toContain('per_page=10');

        $this->get(route('eventos.actividades.index', $this->eventoA), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);
        $this->get(route('eventos.actividades.index', [$this->eventoA, 'per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });

    it('lo ven el Administrador y el Organizador; el resto y lo ajeno, no', function () {
        $this->actingAs($this->organizadorA)->get(route('eventos.actividades.index', $this->eventoA))->assertOk();
        $this->actingAs($this->registroA)->get(route('eventos.actividades.index', $this->eventoA))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('eventos.actividades.index', $this->eventoB))->assertNotFound();
    });
});

describe('editar, eliminar y papelera', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->actividad = ActividadEvento::factory()->deEvento($this->eventoA)->create(['titulo' => 'Apertura']);
        $this->vieja = ActividadEvento::factory()->deEvento($this->cancelado)->create(['titulo' => 'Vieja']);
        $this->actingAs($this->adminA);
    });

    it('edita, elimina con borrado suave y restaura', function () {
        $ruta = [$this->eventoA, $this->actividad];
        $this->get(route('eventos.actividades.edit', $ruta))->assertOk()->assertSee('value="Apertura"', false);
        $this->put(route('eventos.actividades.update', $ruta), datosDeActividad(['titulo' => 'Bienvenida']))->assertSessionHas('ok');
        $this->delete(route('eventos.actividades.destroy', $ruta))->assertSessionHas('ok');
        assertEnLista($this->get(route('eventos.actividades.papelera', $this->eventoA)), 'Bienvenida');
        $this->post(route('eventos.actividades.restaurar', $ruta))->assertSessionHas('ok');

        $fila = DB::table('actividades_evento')->where('id_actividad', $this->actividad->getKey())->first();
        expect($fila->titulo)->toBe('Bienvenida')->and($fila->deleted_at)->toBeNull()->and($fila->updated_by)->toBe($this->adminA->id);
    });

    it('la de otro evento es 404 aunque sea de la organización', function () {
        $this->put(route('eventos.actividades.update', [$this->eventoA, $this->vieja]), datosDeActividad())->assertNotFound();
        $this->delete(route('eventos.actividades.destroy', [$this->eventoA, $this->vieja]))->assertNotFound();
        $this->post(route('eventos.actividades.restaurar', [$this->eventoA, $this->vieja]))->assertNotFound();
    });

    it('en un evento terminado no se edita, borra ni restaura (RN-35)', function () {
        $ruta = [$this->cancelado, $this->vieja];
        $this->put(route('eventos.actividades.update', $ruta), datosDeActividad())->assertSessionHas('error');
        $this->delete(route('eventos.actividades.destroy', $ruta))->assertSessionHas('error');
        DB::table('actividades_evento')->where('id_actividad', $this->vieja->getKey())->update(['deleted_at' => now()]);
        $this->post(route('eventos.actividades.restaurar', $ruta))->assertSessionHas('error');

        $fila = DB::table('actividades_evento')->where('id_actividad', $this->vieja->getKey())->first();
        expect($fila->titulo)->toBe('Vieja')->and($fila->deleted_at)->not->toBeNull();
    });

    it('la papelera y restaurar son solo del Administrador', function () {
        $this->delete(route('eventos.actividades.destroy', [$this->eventoA, $this->actividad]));

        $this->actingAs($this->organizadorA)->get(route('eventos.actividades.papelera', $this->eventoA))->assertForbidden();
        $this->actingAs($this->organizadorA)->post(route('eventos.actividades.restaurar', [$this->eventoA, $this->actividad]))->assertForbidden();
        $this->actingAs($this->registroA)->delete(route('eventos.actividades.destroy', [$this->cancelado, $this->vieja]))->assertForbidden();
    });
});
