<?php

use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\RolComite;
use App\Models\TareaComite;
use App\Models\User;
use App\Services\ComiteMiembroService;
use Database\Factories\ComiteMiembroFactory;
use Database\Factories\TareaComiteFactory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());
    TareaComiteFactory::asegurarEstado(EstadoTarea::PENDIENTE);
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    $org = Organizacion::factory()->create();
    $evento = Evento::factory()->deOrganizacion($org)->create();
    $this->comite = ComiteEvento::factory()->deEvento($evento)->create();
    $otro = ComiteEvento::factory()->deEvento($evento)->create();
    $this->miembro = ComiteMiembro::factory()->deComite($this->comite)->create();
    $this->deOtroComite = ComiteMiembro::factory()->deComite($otro)->create();
    $this->tarea = TareaComite::factory()->deComite($this->comite)->create();
    $this->admin = User::factory()->deOrganizacion($org)->create();
    $this->actingAs($this->admin);
    $this->asignar = function (TareaComite $tarea, int $miembro) {
        $tarea->id_miembro = $miembro;
        $tarea->save();
    };
});

it('el comité tiene sus tareas, y la tarea su responsable y su estado', function () {
    ($this->asignar)($this->tarea, $this->miembro->getKey());

    expect($this->comite->tareas->pluck('id_tarea')->all())->toBe([$this->tarea->getKey()])
        ->and($this->tarea->responsable->is($this->miembro))->toBeTrue()
        ->and($this->tarea->estado->nombre_estado_tarea)->toBe('Pendiente')
        ->and($this->miembro->tareas->pluck('id_tarea')->all())->toBe([$this->tarea->getKey()]);
});

it('la base no admite de responsable a un miembro de otro comité (RN-15)', function () {
    expect(fn () => ($this->asignar)($this->tarea, $this->deOtroComite->getKey()))->toThrow(QueryException::class);
});

it('al quitar a un miembro sus tareas quedan sin responsable, también las de la papelera, con auditoría', function () {
    $this->actingAs(User::whereNull('id_organizacion')->first());
    $borrada = TareaComite::factory()->deComite($this->comite)->create();
    $this->actingAs($this->admin);
    ($this->asignar)($this->tarea, $this->miembro->getKey());
    ($this->asignar)($borrada, $this->miembro->getKey());
    $borrada->delete();

    app(ComiteMiembroService::class)->eliminar(ComiteMiembro::findOrFail($this->miembro->getKey()));

    $filas = DB::table('tareas_comite')->orderBy('id_tarea')->get();
    expect($filas->pluck('id_miembro')->all())->toBe([null, null])
        ->and($filas->pluck('updated_by')->all())->toBe([$this->admin->id, $this->admin->id]);
});
