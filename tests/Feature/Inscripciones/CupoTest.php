<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/**
 * RN-04, RN-37 y RN-43: solo las Confirmadas ocupan cupo.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $this->org = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->evento = Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::ABIERTO)->create(['cupo' => 2]);
    $this->con = fn (int $estado): Inscripcion => Inscripcion::factory()->deEvento($this->evento)->enEstado($estado)->create();
    $this->nueva = function (): array {
        $participante = Participante::factory()->deOrganizacion($this->org)->create();
        $respuesta = $this->actingAs($this->admin)->post(route('eventos.inscripciones.store', $this->evento), ['id_participante' => $participante->getKey()]);

        return [$respuesta, (int) DB::table('inscripciones')->where('id_participante', $participante->getKey())->value('id_estado_inscripcion')];
    };
});

it('nace Pendiente mientras las Confirmadas no llenen el cupo, aunque haya más Pendientes que lugares', function () {
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    ($this->con)(EstadoInscripcion::PENDIENTE);
    ($this->con)(EstadoInscripcion::PENDIENTE);
    ($this->con)(EstadoInscripcion::LISTA_ESPERA);
    ($this->con)(EstadoInscripcion::CANCELADA);
    $borrada = ($this->con)(EstadoInscripcion::CONFIRMADA);
    $this->actingAs($this->admin);
    $borrada->delete();

    [$respuesta, $estado] = ($this->nueva)();

    $respuesta->assertSessionMissing('aviso');
    expect($estado)->toBe(EstadoInscripcion::PENDIENTE);
});

it('con el cupo lleno de Confirmadas nace en Lista de espera, y se avisa antes y después', function () {
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    $participante = Participante::factory()->deOrganizacion($this->org)->create();
    $this->actingAs($this->admin)->get(route('eventos.inscripciones.create', ['evento' => $this->evento, 'participante' => $participante->getKey()]))
        ->assertSee('quedará en Lista de espera');

    [$respuesta, $estado] = ($this->nueva)();

    $respuesta->assertSessionHas('aviso', 'El cupo está lleno: quedó en Lista de espera.');
    expect($estado)->toBe(EstadoInscripcion::LISTA_ESPERA);
});

it('sin cupo no hay lista de espera', function () {
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['cupo' => null]);
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    ($this->con)(EstadoInscripcion::CONFIRMADA);

    expect(($this->nueva)()[1])->toBe(EstadoInscripcion::PENDIENTE);
});

it('el cupo no se baja por debajo de las Confirmadas, y sí hasta ellas aunque haya Pendientes', function () {
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['cupo' => 10]);
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    ($this->con)(EstadoInscripcion::PENDIENTE);
    $this->actingAs($this->admin);
    $evento = $this->evento->fresh();
    $editar = fn (?int $cupo) => $this->put(route('eventos.update', $evento), [
        'nombre_evento' => $evento->nombre_evento, 'id_tipo_evento' => $evento->id_tipo_evento, 'costo' => '0', 'cupo' => $cupo,
        'fecha_inicio' => $evento->fecha_inicio->format('Y-m-d\TH:i'), 'fecha_fin' => $evento->fecha_fin->format('Y-m-d\TH:i'),
    ]);
    $cupo = fn () => DB::table('eventos')->where('id_evento', $evento->getKey())->value('cupo');

    $editar(1)->assertSessionHasErrors(['cupo' => 'Hay 2 inscripciones confirmadas: el cupo no puede ser menor.']);
    expect($cupo())->toBe(10);
    $editar(2)->assertSessionHasNoErrors();
    expect($cupo())->toBe(2);
    $editar(null)->assertSessionHasNoErrors();
    expect($cupo())->toBeNull();
});
