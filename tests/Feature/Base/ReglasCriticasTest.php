<?php

use App\Enums\Rol;
use App\Models\AsistenciaEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * Las cuatro reglas que no se pueden romper, recorridas de punta a punta por la API (cupo, pagos, asistencia y plan).
 * Cada una tiene además sus pruebas en la carpeta de su entidad; acá se ve que siguen valiendo juntas.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_eventos' => null, 'max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_eventos' => null, 'max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['cupo' => 1, 'costo' => 100, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->participante = fn () => Inquilino::como($this->org, fn () => Participante::factory()->deOrganizacion($this->org)->create());
    $admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();

    auth()->forgetGuards();
    Sanctum::actingAs($admin);

    $this->inscribir = fn () => $this->postJson('/api/inscripciones', ['id_evento' => $this->evento->id_evento, 'id_participante' => ($this->participante)()->id_participante])
        ->assertCreated()->json('data.id_inscripcion');
    $this->confirmar = fn (int $id) => $this->patchJson("/api/inscripciones/{$id}/estado", ['estado' => EstadoInscripcion::CONFIRMADA]);
    $this->inscripcion = fn (int $id) => Inquilino::como($this->org, fn () => Inscripcion::findOrFail($id));
});

test('el cupo no se pasa: con el lugar tomado se cae en lista de espera y no se confirma', function () {
    $primera = ($this->inscribir)();
    ($this->confirmar)($primera)->assertOk();
    $segunda = ($this->inscribir)();

    expect(($this->inscripcion)($segunda)->id_estado_inscripcion)->toBe(EstadoInscripcion::LISTA_ESPERA);
    ($this->confirmar)($segunda)->assertUnprocessable();
    expect(($this->inscripcion)($segunda)->id_estado_inscripcion)->toBe(EstadoInscripcion::LISTA_ESPERA);
});

test('los abonos nunca pasan del monto, ni por un centavo', function () {
    $id = ($this->inscribir)();
    $abonar = fn (string $monto) => $this->postJson("/api/inscripciones/{$id}/pagos", ['monto' => $monto, 'fecha_pago' => now()->toDateString(), 'id_metodo_pago' => 1]);

    $abonar('99.90')->assertCreated();
    $abonar('0.11')->assertUnprocessable();
    $abonar('0.10')->assertCreated();
    $abonar('0.01')->assertUnprocessable();

    expect(Inquilino::como($this->org, fn () => Pago::query()->sum('monto')))->toEqual('100.00');
});

test('una sola asistencia por inscripción, y solo si está confirmada', function () {
    $id = ($this->inscribir)();
    $entrar = fn () => $this->postJson('/api/asistencias/escanear', ['id_inscripcion' => $id]);

    $entrar()->assertUnprocessable();
    ($this->confirmar)($id)->assertOk();

    $hora = $entrar()->assertCreated()->json('data.fecha_hora_entrada');
    $this->travel(5)->minutes();
    $entrar()->assertOk()->assertJsonPath('data.fecha_hora_entrada', $hora);

    expect(Inquilino::como($this->org, fn () => AsistenciaEvento::withTrashed()->count()))->toBe(1);
});

test('los límites del plan frenan antes de crear', function () {
    DB::table('planes')->update(['max_eventos' => 1, 'max_participantes' => 1]);
    ($this->participante)();

    $this->postJson('/api/participantes', ['nombres' => 'Ana', 'apellidos' => 'Paz', 'id_sexo' => 2])->assertUnprocessable()->assertJsonValidationErrors('plan');
    $this->postJson("/api/eventos/{$this->evento->id_evento}/duplicar", ['fecha_inicio' => '2027-09-01 08:00'])->assertUnprocessable();

    expect(Inquilino::como($this->org, fn () => [Participante::query()->count(), Evento::query()->count()]))->toBe([1, 1]);
});
