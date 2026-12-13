<?php

use App\Enums\Rol;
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
        $this->get(route('eventos.show', $this->cancelado))->assertDontSee(route('eventos.actividades.create', $this->cancelado), false);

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
