<?php

use App\Models\ComiteEvento;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\TareaComite;
use App\Models\User;
use Database\Factories\TareaComiteFactory;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    TareaComiteFactory::asegurarEstado(EstadoTarea::PENDIENTE);
    $orgA = Organizacion::factory()->create();
    $this->userA = User::factory()->deOrganizacion($orgA)->create();
    $this->comite = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion($orgA)->create())->create();
    $ajeno = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion(Organizacion::factory()->create())->create())->create();
    $this->deA = TareaComite::factory()->deComite($this->comite)->create();
    $this->deB = TareaComite::factory()->deComite($ajeno)->create();
    $this->actingAs($this->userA);
});

it('nace Pendiente y sin responsable, con auditoría y borrado suave', function () {
    expect($this->deA->id_estado_tarea)->toBe(EstadoTarea::PENDIENTE)->and($this->deA->id_miembro)->toBeNull();
    $this->deA->update(['titulo' => 'Otra']);
    $this->deA->delete();

    $fila = DB::table('tareas_comite')->where('id_tarea', $this->deA->getKey())->first();
    expect($fila->created_by)->toBe($this->superadmin->id)->and($fila->updated_by)->toBe($this->userA->id)
        ->and($fila->deleted_by)->toBe($this->userA->id)->and($fila->deleted_at)->not->toBeNull();
});

it('solo se ven las de comités de la organización, y ninguna sin inquilino', function () {
    expect(TareaComite::pluck('id_tarea')->all())->toBe([$this->deA->getKey()])->and(TareaComite::find($this->deB->getKey()))->toBeNull();

    auth()->logout();
    expect(TareaComite::count())->toBe(0);
});

it('el comité, el responsable y el estado no se asignan en masa', function () {
    $tarea = new TareaComite(['titulo' => 'X', 'id_comite' => 99, 'id_miembro' => 99, 'id_estado_tarea' => EstadoTarea::COMPLETADA]);

    expect($tarea->id_comite)->toBeNull()->and($tarea->id_miembro)->toBeNull()->and($tarea->id_estado_tarea)->toBe(EstadoTarea::PENDIENTE);
});

it('vence al pasar la fecha límite, salvo completada o cancelada (RF-M5-09)', function (?int $dias, int $estado, bool $vencida) {
    $tarea = new TareaComite(['titulo' => 'X', 'fecha_limite' => $dias === null ? null : today()->addDays($dias)]);
    $tarea->id_estado_tarea = $estado;

    expect($tarea->estaVencida())->toBe($vencida);
})->with([
    'ayer, pendiente' => [-1, EstadoTarea::PENDIENTE, true],
    'ayer, en proceso' => [-1, EstadoTarea::EN_PROCESO, true],
    'hoy' => [0, EstadoTarea::PENDIENTE, false],
    'mañana' => [1, EstadoTarea::PENDIENTE, false],
    'ayer, completada' => [-1, EstadoTarea::COMPLETADA, false],
    'ayer, cancelada' => [-1, EstadoTarea::CANCELADA, false],
    'sin fecha' => [null, EstadoTarea::PENDIENTE, false],
]);
