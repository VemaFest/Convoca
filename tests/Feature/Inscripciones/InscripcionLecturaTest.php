<?php

use App\Enums\Rol;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;
use Laravel\Sanctum\Sanctum;

/**
 * Matriz §8.4: un usuario con rol Participante no lee inscripciones ajenas, aunque sean de su organización.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    InscripcionFactory::asegurarEstado(1);
    $org = Organizacion::factory()->create();
    $this->inscripcion = Inscripcion::factory()->deEvento(Evento::factory()->deOrganizacion($org)->create())->create();
    $this->participante = User::factory()->deOrganizacion($org)->conRol(Rol::Participante)->create();
});

it('el rol Participante no la lee, ni en la web ni en la API', function (string $ruta) {
    $url = str_replace(['{i}', '{e}'], [$this->inscripcion->getKey(), $this->inscripcion->id_evento], $ruta);

    if (str_starts_with($url, '/api/')) {
        Sanctum::actingAs($this->participante);
        $this->getJson($url)->assertForbidden();
    } else {
        $this->actingAs($this->participante)->get($url)->assertForbidden();
    }
})->with([
    '/inscripciones/{i}',
    '/eventos/{e}/inscripciones',
    '/api/inscripciones/{i}',
    '/api/inscripciones/{i}/saldo',
    '/api/eventos/{e}/inscripciones',
    '/api/eventos/{e}/lista-espera',
]);
