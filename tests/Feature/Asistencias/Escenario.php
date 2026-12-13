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
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;

/**
 * Dos organizaciones con sus usuarios y un evento Abierto con una inscripción Confirmada. Queda autenticado quien
 * está en la puerta.
 */
function escenarioDeAsistencia(object $t): void
{
    $t->seed(RolesSeeder::class);
    $t->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $t->seed(CatalogosSeeder::class);
    // El sembrador deja la sesión cerrada.
    $t->actingAs(User::whereNull('id_organizacion')->firstOrFail());

    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }

    [$t->org, $t->otra] = [Organizacion::factory()->create(), Organizacion::factory()->create()];
    $t->admin = User::factory()->deOrganizacion($t->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $t->organizador = User::factory()->deOrganizacion($t->org)->conRol(Rol::Organizador)->create();
    $t->registro = User::factory()->deOrganizacion($t->org)->conRol(Rol::RegistroEntrada)->create();
    $t->participante = User::factory()->deOrganizacion($t->org)->conRol(Rol::Participante)->create();
    $t->ajeno = User::factory()->deOrganizacion($t->otra)->conRol(Rol::AdministradorOrganizacion)->create();

    $t->evento = eventoConEstado($t->org, EstadoEvento::ABIERTO, 'Congreso de entrada');
    $t->inscripcion = inscritoEn($t->evento, $t->org, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Ana', 'apellidos' => 'Puerta']);
    $t->actingAs($t->registro);
}

/**
 * @param  array<string, mixed>  $datos
 */
function eventoConEstado(Organizacion $org, int $estado, string $nombre, array $datos = []): Evento
{
    return Evento::factory()->deOrganizacion($org)->enEstado($estado)->create(['nombre_evento' => $nombre] + $datos);
}

/**
 * @param  array<string, mixed>  $persona
 */
function inscritoEn(Evento $evento, Organizacion $org, int $estado, array $persona = []): Inscripcion
{
    return Inscripcion::factory()->deEvento($evento)
        ->deParticipante(Participante::factory()->deOrganizacion($org)->create($persona))->enEstado($estado)->create();
}
