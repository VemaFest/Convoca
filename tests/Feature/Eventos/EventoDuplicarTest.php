<?php

use App\Enums\Rol;
use App\Models\ActividadEvento;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\Sede;
use App\Models\TareaComite;
use App\Models\User;
use App\Services\EventoService;
use Database\Factories\ComiteMiembroFactory;
use Database\Factories\TareaComiteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    ComiteMiembroFactory::asegurarRol(RolComite::COORDINADOR);
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    foreach ([1, 3] as $estado) {
        TareaComiteFactory::asegurarEstado($estado);
    }
    // El estado Borrador tiene que existir en el catálogo: la copia nace en él.
    Evento::factory()->deOrganizacion($borrador = Organizacion::factory()->create())->create();
    $this->org = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->org)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->org)->conRol(Rol::RegistroEntrada)->create();
    $this->ajeno = Evento::factory()->deOrganizacion($borrador)->create();

    Storage::disk('public')->put('logos-eventos/original.png', 'png');
    $this->origen = Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::FINALIZADO)
        ->create(['nombre_evento' => 'Retiro', 'cupo' => 50, 'costo' => '120.00', 'fecha_inicio' => '2026-05-01 08:00', 'fecha_fin' => '2026-05-02 17:00']);
    DB::table('eventos')->where('id_evento', $this->origen->getKey())->update(['logo_path' => 'logos-eventos/original.png']);
    ActividadEvento::factory()->deEvento($this->origen)->create(['titulo' => 'Apertura']);
    ActividadEvento::factory()->deEvento($this->origen)->create(['titulo' => 'Quitada'])->delete();

    $comite = ComiteEvento::factory()->deEvento($this->origen)->create(['nombre_comite' => 'Logística']);
    ComiteEvento::factory()->deEvento($this->origen)->create(['nombre_comite' => 'En la papelera'])->delete();
    $this->ana = Participante::factory()->deOrganizacion($this->org)->create();
    $this->ida = Participante::factory()->deOrganizacion($this->org)->create();
    $ana = ComiteMiembro::factory()->deComite($comite)->deParticipante($this->ana)->coordinador()->create();
    $ida = ComiteMiembro::factory()->deComite($comite)->deParticipante($this->ida)->create();
    ComiteMiembro::factory()->deComite($comite)->create()->delete();
    foreach ([['De Ana', $ana], ['De quien se fue', $ida]] as [$titulo, $miembro]) {
        $tarea = TareaComite::factory()->deComite($comite)->enEstado(EstadoTarea::COMPLETADA)->create(['titulo' => $titulo, 'fecha_limite' => '2026-04-01']);
        $tarea->id_miembro = $miembro->getKey();
        $tarea->save();
    }
    TareaComite::factory()->deComite($comite)->create(['titulo' => 'Borrada'])->delete();
    Inscripcion::factory()->deEvento($this->origen)->create();
    DB::table('participantes')->where('id_participante', $this->ida->getKey())->update(['deleted_at' => now()]);

    $this->actingAs($this->organizadorA);
    $this->copia = fn () => DB::table('eventos')->where('nombre_evento', 'Retiro (copia)')->first();
});

it('copia en Borrador los datos, la agenda, los comités, su gente y sus tareas, sin inscripciones', function () {
    $respuesta = $this->post(route('eventos.duplicar.store', $this->origen));
    $copia = ($this->copia)();
    $respuesta->assertRedirect(route('eventos.show', $copia->id_evento))->assertSessionHas('ok');

    expect([$copia->id_estado_evento, $copia->cupo, $copia->costo, $copia->fecha_inicio, $copia->id_organizacion, $copia->created_by])
        ->toBe([EstadoEvento::BORRADOR, 50, '120.00', '2026-05-01 08:00:00', $this->org->getKey(), $this->organizadorA->id])
        ->and(DB::table('actividades_evento')->where('id_evento', $copia->id_evento)->pluck('titulo')->all())->toBe(['Apertura'])
        ->and(DB::table('inscripciones')->where('id_evento', $copia->id_evento)->count())->toBe(0);

    $comite = DB::table('comites_evento')->where('id_evento', $copia->id_evento)->sole();
    $miembro = DB::table('comite_miembros')->where('id_comite', $comite->id_comite)->sole();
    expect($comite->nombre_comite)->toBe('Logística')
        ->and([$miembro->id_participante, $miembro->id_rol_comite])->toBe([$this->ana->getKey(), RolComite::COORDINADOR]);

    expect(DB::table('tareas_comite')->where('id_comite', $comite->id_comite)->orderBy('id_tarea')->get()
        ->map(fn ($t) => [$t->titulo, $t->id_miembro, $t->id_estado_tarea, $t->fecha_limite])->all())
        ->toBe([['De Ana', $miembro->id_miembro, EstadoTarea::PENDIENTE, null], ['De quien se fue', null, EstadoTarea::PENDIENTE, null]]);

    // El original queda como estaba.
    expect(DB::table('tareas_comite')->where('id_estado_tarea', EstadoTarea::COMPLETADA)->count())->toBe(2);
});

it('la copia tiene su propio archivo de logo, y un nombre largo se recorta', function () {
    DB::table('eventos')->where('id_evento', $this->origen->getKey())->update(['nombre_evento' => str_repeat('ñ', 150)]);
    $this->post(route('eventos.duplicar.store', $this->origen))->assertSessionHas('ok');

    $copia = DB::table('eventos')->orderByDesc('id_evento')->first();
    expect($copia->logo_path)->not->toBe('logos-eventos/original.png')->toStartWith('logos-eventos/')
        ->and(mb_strlen($copia->nombre_evento))->toBe(150)->and($copia->nombre_evento)->toEndWith(' (copia)');
    Storage::disk('public')->assertExists([$copia->logo_path, 'logos-eventos/original.png']);
});

it('respeta el límite del plan y no deja nada a medias (RN-08)', function () {
    $this->org->plan->update(['max_eventos' => 1]);

    $this->post(route('eventos.duplicar.store', $this->origen))->assertSessionHas('error');

    expect(($this->copia)())->toBeNull()->and(Storage::disk('public')->allFiles())->toBe(['logos-eventos/original.png']);
});

it('si falla a mitad de camino no queda ni la copia ni su archivo de logo', function () {
    ActividadEvento::creating(fn () => throw new RuntimeException('se cortó'));

    expect(fn () => app(EventoService::class)->duplicar(Evento::findOrFail($this->origen->getKey())))->toThrow(RuntimeException::class)
        ->and(($this->copia)())->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe(['logos-eventos/original.png']);
});

it('no duplica con el tipo o la sede en la papelera', function (string $tabla, string $llave, string $mensaje) {
    if ($tabla === 'sedes') {
        $this->actingAs($this->adminA);
        DB::table('eventos')->where('id_evento', $this->origen->getKey())->update(['id_sede' => Sede::factory()->deOrganizacion($this->org)->create()->getKey()]);
    }
    DB::table($tabla)->where('id_organizacion', $this->org->getKey())->update(['deleted_at' => now()]);

    $this->post(route('eventos.duplicar.store', $this->origen))->assertSessionHas('error', $mensaje);

    expect(($this->copia)())->toBeNull();
})->with([
    'tipo' => ['catalogo_tipos_evento', 'id_tipo_evento', 'No se puede duplicar: su tipo está en la papelera. Restauralo primero.'],
    'sede' => ['sedes', 'id_sede', 'No se puede duplicar: su sede está en la papelera. Restaurala primero.'],
]);

it('lo ofrece en el detalle, confirma, y es de quien gestiona eventos', function () {
    $this->get(route('eventos.show', $this->origen))->assertSee(route('eventos.duplicar', $this->origen), false);
    $this->get(route('eventos.duplicar', $this->origen))->assertOk()->assertSee('¿Duplicar «Retiro»?');

    $this->actingAs($this->registroA)->get(route('eventos.duplicar', $this->origen))->assertForbidden();
    $this->actingAs($this->registroA)->post(route('eventos.duplicar.store', $this->origen))->assertForbidden();
    $this->actingAs($this->adminA)->post(route('eventos.duplicar.store', $this->ajeno))->assertNotFound();

    expect(($this->copia)())->toBeNull();
});

it('se duplica también por la API', function () {
    auth()->logout();
    Auth::forgetGuards();
    $url = "/api/eventos/{$this->origen->getKey()}/duplicar";
    $this->postJson($url)->assertUnauthorized();

    Sanctum::actingAs($this->registroA);
    $this->postJson($url)->assertForbidden();
    Sanctum::actingAs($this->adminA);
    $this->postJson($url)->assertCreated()->assertJsonPath('data.nombre_evento', 'Retiro (copia)');
    $this->postJson("/api/eventos/{$this->ajeno->getKey()}/duplicar")->assertNotFound();
});
