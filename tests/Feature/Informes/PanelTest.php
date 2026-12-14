<?php

use App\Enums\Rol;
use App\Models\ActividadEvento;
use App\Models\ComiteEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\TareaComite;
use App\Models\User;
use App\Services\DashboardService;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/** Los paneles de la organización y de la plataforma (RF-M8-01 y 11). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($this->super);
    $this->travelTo('2027-05-10 12:00:00');

    DB::table('planes')->update(['max_eventos' => null, 'max_participantes' => null]);
    $this->org = Organizacion::factory()->create(['nombre_organizacion' => 'Club Alfa']);
    $this->otra = Organizacion::factory()->create(['nombre_organizacion' => 'Club Beta']);
    DB::table('planes')->update(['max_eventos' => null, 'max_participantes' => null]);
    $this->evento = fn (string $nombre, string $inicio, string $fin, int $estado = EstadoEvento::ABIERTO, ?Organizacion $org = null) => Evento::factory()
        ->deOrganizacion($org ?? $this->org)->create(['nombre_evento' => $nombre, 'fecha_inicio' => $inicio, 'fecha_fin' => $fin, 'cupo' => 40, 'costo' => 100, 'id_estado_evento' => $estado]);
    $this->inscribir = fn (Evento $evento, int $estado = EstadoInscripcion::CONFIRMADA, float $abono = 0, ?Organizacion $org = null) => Inquilino::como($org ?? $this->org, function () use ($evento, $estado, $abono, $org) {
        $inscripcion = Inscripcion::factory()->deEvento($evento)->deParticipante(Participante::factory()->deOrganizacion($org ?? $this->org)->create())
            ->create(['id_estado_inscripcion' => $estado, 'monto' => 100, 'fecha_inscripcion' => '2027-05-02']);
        if ($abono > 0) {
            Pago::factory()->deInscripcion($inscripcion)->create(['monto' => $abono]);
        }

        return $inscripcion;
    });
    $this->panel = fn (?int $evento = null) => Inquilino::como($this->org, fn () => app(DashboardService::class)->organizacion($evento));
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create();
});

test('cuenta solo lo de la organización: estados, participantes, inscripciones del mes y dinero', function () {
    $futuro = ($this->evento)('Retiro', '2027-06-01 08:00', '2027-06-03 17:00');
    ($this->evento)('Borrador', '2027-07-01 08:00', '2027-07-01 17:00', EstadoEvento::BORRADOR);
    ($this->inscribir)($futuro, EstadoInscripcion::CONFIRMADA, 100);
    ($this->inscribir)($futuro, EstadoInscripcion::PENDIENTE, 30);
    ($this->inscribir)($futuro, EstadoInscripcion::CANCELADA);
    $vieja = ($this->inscribir)($futuro, EstadoInscripcion::LISTA_ESPERA);
    DB::table('inscripciones')->where('id_inscripcion', $vieja->id_inscripcion)->update(['fecha_inscripcion' => '2027-04-30']);
    $ajeno = ($this->evento)('Ajeno', '2027-06-01 08:00', '2027-06-01 17:00', EstadoEvento::ABIERTO, $this->otra);
    ($this->inscribir)($ajeno, EstadoInscripcion::CONFIRMADA, 100, $this->otra);

    $datos = ($this->panel)();

    expect($datos['eventosPorEstado']->pluck('total', 'id')->all())->toBe([1 => 1, 2 => 1, 3 => 0, 4 => 0, 5 => 0])
        ->and($datos['participantes'])->toBe(4)
        ->and($datos['inscripcionesDelMes'])->toBe(2)
        ->and($datos['cupoAbierto'])->toBe(40)
        ->and((float) $datos['recaudado'])->toBe(130.0)
        // Pendiente y Confirmada: una al día de dos; se deben 70.
        ->and($datos['pagos'])->toMatchArray(['total' => 2, 'al_dia' => 1, 'con_saldo' => 1])
        ->and((float) $datos['pagos']['por_cobrar'])->toBe(70.0);
});

test('sin evento en curso destaca el próximo, con sus confirmados, y muestra las tareas abiertas', function () {
    ($this->evento)('Después', '2027-08-01 08:00', '2027-08-01 17:00');
    $proximo = ($this->evento)('Pronto', '2027-05-20 08:00', '2027-05-20 17:00', EstadoEvento::CERRADO);
    ($this->evento)('Sin publicar', '2027-05-12 08:00', '2027-05-12 17:00', EstadoEvento::BORRADOR);
    ($this->inscribir)($proximo);
    Inquilino::como($this->org, function () use ($proximo) {
        $comite = ComiteEvento::factory()->deEvento($proximo)->create();
        foreach ([['Sin fecha', null, EstadoTarea::PENDIENTE], ['Atrasada', '2027-05-01', EstadoTarea::PENDIENTE], ['Hecha', '2027-05-01', EstadoTarea::COMPLETADA]] as [$titulo, $limite, $estado]) {
            TareaComite::factory()->deComite($comite)->create(['titulo' => $titulo, 'fecha_limite' => $limite])->forceFill(['id_estado_tarea' => $estado])->save();
        }
    });

    $datos = ($this->panel)();

    expect($datos['evento'])->toBeNull()
        ->and($datos['proximos']->pluck('nombre_evento')->all())->toBe(['Pronto', 'Después'])
        ->and($datos['proximo']->nombre_evento)->toBe('Pronto')
        ->and((int) $datos['proximo']->inscritos_confirmados)->toBe(1)
        ->and($datos['tareas']->pluck('titulo')->all())->toBe(['Atrasada', 'Sin fecha']);

    $this->actingAs(($this->usuario)(Rol::Organizador))->get('/inicio')->assertOk()
        ->assertSee('en 10 días')->assertSee('Vencidas')->assertSee('Atrasada')->assertDontSee('Hecha');
});

test('con un evento en curso muestra las entradas y su agenda; si hay dos, el que empezó primero y se puede cambiar', function () {
    $segundo = ($this->evento)('Taller', '2027-05-10 08:00', '2027-05-11 17:00');
    $primero = ($this->evento)('Campamento', '2027-05-09 08:00', '2027-05-10 09:00');
    ($this->inscribir)($primero);
    Inquilino::como($this->org, function () use ($primero) {
        ActividadEvento::factory()->deEvento($primero)->create(['titulo' => 'Fogata', 'fecha_hora_inicio' => '2027-05-10 11:00', 'fecha_hora_fin' => '2027-05-10 13:00']);
    });

    expect(($this->panel)()['evento']->nombre_evento)->toBe('Campamento')
        ->and(($this->panel)($segundo->id_evento)['evento']->nombre_evento)->toBe('Taller')
        ->and(($this->panel)()['entradas'])->toBe(['presentes' => 0, 'confirmadas' => 1]);

    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->get('/inicio')->assertOk()
        ->assertSee('Entradas registradas')->assertSee('Fogata')->assertSee('Ahora')->assertSee('Taller');
});

test('cada quien ve lo suyo al entrar', function () {
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get('/inicio')->assertOk()->assertDontSee('Resumen')->assertDontSee('Organizaciones activas');

    $this->actingAs($this->super)->get('/inicio')->assertOk()->assertSee('Organizaciones activas')->assertSee('Club Alfa')->assertSee('Club Beta');

    $this->actingAs($this->super)->withSession([Inquilino::SESION => $this->org->id_organizacion])->get('/inicio')
        ->assertOk()->assertSee('Resumen')->assertDontSee('Organizaciones activas');
});

test('el panel de la plataforma cuenta por organización y señala las que están por vencer', function () {
    ($this->evento)('Retiro', '2027-06-01 08:00', '2027-06-01 17:00');
    Participante::factory()->count(2)->deOrganizacion($this->otra)->create();
    DB::table('organizaciones')->where('id_organizacion', $this->org->id_organizacion)->update(['id_modalidad' => 2, 'fecha_vencimiento' => '2027-05-15']);
    DB::table('organizaciones')->where('id_organizacion', $this->otra->id_organizacion)->update(['activa' => false]);

    $datos = app(DashboardService::class)->plataforma();
    $porNombre = $datos['organizaciones']->keyBy('nombre_organizacion');

    expect($datos['activas'])->toBe(1)
        ->and($datos['porVencer']->pluck('nombre_organizacion')->all())->toBe(['Club Alfa'])
        ->and($porNombre['Club Alfa']->eventos_count)->toBe(1)
        ->and($porNombre['Club Beta']->participantes_count)->toBe(2);
});

test('la API entrega los dos paneles a quien corresponde', function () {
    ($this->evento)('Retiro', '2027-06-01 08:00', '2027-06-01 17:00');
    auth()->forgetGuards();

    Sanctum::actingAs(($this->usuario)(Rol::Organizador));
    $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.proximos_eventos.0.nombre_evento', 'Retiro');
    $this->getJson('/api/plataforma/dashboard')->assertForbidden();

    Sanctum::actingAs(($this->usuario)(Rol::RegistroEntrada));
    $this->getJson('/api/dashboard')->assertForbidden();

    Sanctum::actingAs($this->super);
    $this->getJson('/api/plataforma/dashboard')->assertOk()->assertJsonPath('data.organizaciones_activas', 2);
});
