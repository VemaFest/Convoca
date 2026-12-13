<?php

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\User;
use App\Services\ComiteService;
use App\Services\EventoEstadoService;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $this->org = Organizacion::factory()->create();
    // Deja en el catálogo el estado al que la otra petición va a pasar el evento.
    Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->evento = Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::ABIERTO)->create();
    $this->actingAs(User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create());
});

it('comités: no se crea en un evento que otra petición ya canceló', function () {
    $comoLlego = Evento::findOrFail($this->evento->getKey());
    app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->evento->getKey()), EstadoEvento::CANCELADO);

    expect(fn () => app(ComiteService::class)->crear($comoLlego, ['nombre_comite' => 'Tarde']))->toThrow(ReglaDeNegocio::class)
        ->and(DB::table('comites_evento')->count())->toBe(0);
});

it('comités: el evento no se cancela entre que se comprueba y se crea', function () {
    mientrasOtraPeticion(
        fn () => app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->evento->getKey()), EstadoEvento::CANCELADO),
        fn () => app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'A la vez']),
    );

    expect(DB::table('comites_evento')->count())->toBe(1)
        ->and(DB::table('eventos')->where('id_evento', $this->evento->getKey())->value('id_estado_evento'))->toBe(EstadoEvento::ABIERTO);
});

it('comités: no se edita ni se borra en un evento que otra petición ya canceló', function (string $verbo) {
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $comite->load('evento');
    app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->evento->getKey()), EstadoEvento::CANCELADO);
    $servicio = app(ComiteService::class);

    expect(fn () => $verbo === 'editar' ? $servicio->actualizar($comite, ['nombre_comite' => 'Tarde']) : $servicio->eliminar($comite))->toThrow(ReglaDeNegocio::class)
        ->and(DB::table('comites_evento')->where('nombre_comite', 'Original')->whereNull('deleted_at')->count())->toBe(1);
})->with(['editar', 'borrar']);
