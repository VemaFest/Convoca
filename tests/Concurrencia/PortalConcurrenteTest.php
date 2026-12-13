<?php

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\EventoEstadoService;
use App\Services\InscripcionPublicaService;
use App\Services\ParticipanteService;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** El portal público con dos envíos, o un cambio del panel, a la vez (CLAUDE.md §3.1.1). */
beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);
    $this->org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_eventos' => null, 'max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO, 'cupo' => 10]);
    Auth::forgetGuards();

    $this->enviar = fn (array $cambios = []) => fn () => Inquilino::como($this->org->getKey(), fn () => app(InscripcionPublicaService::class)->inscribir(
        Organizacion::findOrFail($this->org->getKey()),
        Evento::findOrFail($this->evento->getKey()),
        array_merge([
            'nombres' => 'Rosa', 'apellidos' => 'Mejía', 'id_sexo' => 2, 'identidad' => '0801199012345', 'correo_electronico' => null,
            'telefono' => '9999', 'nombre_contacto' => 'Luis', 'telefono_contacto' => '8888',
        ], $cambios),
    ));
});

test('dos envíos a la vez del mismo participante, escrito distinto, no crean dos personas', function () {
    mientrasOtraPeticion(($this->enviar)(['identidad' => '0801-1990-12345']), ($this->enviar)());

    expect(DB::table('participantes')->count())->toBe(1)->and(DB::table('inscripciones')->count())->toBe(1);
});

test('dos envíos a la vez no pasan del límite de participantes del plan', function () {
    DB::table('planes')->update(['max_participantes' => 1]);

    mientrasOtraPeticion(($this->enviar)(['identidad' => '0101']), ($this->enviar)());

    expect(DB::table('participantes')->count())->toBe(1);
});

test('el evento no se cierra entre la comprobación y el guardado', function () {
    $superadmin = User::query()->whereNull('id_organizacion')->firstOrFail();
    $cerrar = function () use ($superadmin) {
        $this->actingAs($superadmin);
        Inquilino::como($this->org->getKey(), fn () => app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->evento->getKey()), EstadoEvento::CERRADO));
        Auth::forgetGuards();
    };

    $motivo = mientrasOtraPeticion($cerrar, ($this->enviar)(), 'from `participantes`');

    // El cierre queda esperando: la inscripción entra con el evento todavía Abierto.
    expect($motivo)->toBeNull()
        ->and(DB::table('eventos')->value('id_estado_evento'))->toBe(EstadoEvento::ABIERTO)
        ->and(DB::table('inscripciones')->count())->toBe(1);
});

test('dos envíos a la vez a eventos distintos tampoco crean dos personas', function () {
    $this->actingAs(User::query()->whereNull('id_organizacion')->firstOrFail());
    $segundo = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO, 'cupo' => 10]);
    Auth::forgetGuards();
    $alSegundo = fn () => Inquilino::como($this->org->getKey(), fn () => app(InscripcionPublicaService::class)->inscribir(
        Organizacion::findOrFail($this->org->getKey()),
        Evento::findOrFail($segundo->getKey()),
        [
            'nombres' => 'Rosa', 'apellidos' => 'Mejía', 'id_sexo' => 2, 'identidad' => '0801-1990-12345', 'correo_electronico' => null,
            'telefono' => '9999', 'nombre_contacto' => 'Luis', 'telefono_contacto' => '8888',
        ],
    ));

    mientrasOtraPeticion($alSegundo, ($this->enviar)());

    expect(DB::table('participantes')->count())->toBe(1);
});

test('si borran a la persona a mitad del envío, el mensaje no la nombra', function () {
    ($this->enviar)()();
    DB::table('inscripciones')->delete();
    $superadmin = User::query()->whereNull('id_organizacion')->firstOrFail();
    $borrar = function () use ($superadmin) {
        $this->actingAs($superadmin);
        Inquilino::como($this->org->getKey(), fn () => app(ParticipanteService::class)->eliminar(Participante::query()->firstOrFail()));
        Auth::forgetGuards();
    };

    $motivo = mientrasOtraPeticion($borrar, ($this->enviar)(), 'from `participantes`');

    expect($motivo)->toStartWith('No pudimos completar')->not->toContain('Rosa')
        ->and(DB::table('inscripciones')->count())->toBe(0);
});

test('un evento borrado o una organización suspendida después de cargarlos no reciben inscripciones', function (string $cambio) {
    $organizacion = Organizacion::findOrFail($this->org->getKey());
    $evento = Inquilino::como($organizacion, fn () => Evento::findOrFail($this->evento->getKey()));
    DB::table($cambio === 'evento' ? 'eventos' : 'organizaciones')
        ->update($cambio === 'evento' ? ['deleted_at' => now()] : ['activa' => false]);

    expect(fn () => Inquilino::como($organizacion, fn () => app(InscripcionPublicaService::class)->inscribir($organizacion, $evento, [
        'nombres' => 'Rosa', 'apellidos' => 'Mejía', 'id_sexo' => 2, 'identidad' => '1', 'correo_electronico' => null,
        'telefono' => '9', 'nombre_contacto' => 'Luis', 'telefono_contacto' => '8',
    ])))->toThrow(ReglaDeNegocio::class, 'cerradas');

    expect(DB::table('participantes')->count())->toBe(0);
})->with(['evento', 'organización']);
