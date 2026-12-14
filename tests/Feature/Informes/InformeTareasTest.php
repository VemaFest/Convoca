<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\TareaComite;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/** El informe de tareas por comité (RF-M8-07). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null, 'incluye_informes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    Inquilino::como($this->org, function () {
        $this->logistica = ComiteEvento::factory()->deEvento($this->evento)->create(['nombre_comite' => 'Logística']);
        $cocina = ComiteEvento::factory()->deEvento($this->evento)->create(['nombre_comite' => 'Cocina']);
        $miembro = ComiteMiembro::factory()->deComite($this->logistica)->deParticipante(Participante::factory()->deOrganizacion($this->org)->create(['nombres' => 'Luis', 'apellidos' => 'Mora']))->create();
        $conDueno = TareaComite::factory()->deComite($this->logistica)->create(['titulo' => 'Rentar sillas', 'fecha_limite' => '2027-04-10']);
        $conDueno->forceFill(['id_miembro' => $miembro->id_miembro])->save();
        TareaComite::factory()->deComite($cocina)->create(['titulo' => 'Comprar gas', 'fecha_limite' => null]);
    });
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::Organizador)->create();
    $this->url = "/informes/tareas?evento={$this->evento->id_evento}";
});

test('comité, tarea, responsable, fecha y estado, filtrables por comité', function () {
    $this->actingAs($this->admin);

    $this->get($this->url)->assertOk()->assertSeeInOrder(['Logística', 'Rentar sillas', 'Luis Mora', '10/04/2027', 'Pendiente'])->assertSee('Comprar gas')->assertSee('Sin responsable');
    $this->get($this->url."&comite={$this->logistica->id_comite}")->assertSee('Rentar sillas')->assertDontSee('Comprar gas');
    $this->get($this->url.'&formato=xlsx')->assertOk()->assertDownload();
});

test('los comités están en la lista antes de elegir evento: sin recargar solo se redibuja la tabla', function () {
    $this->actingAs($this->admin)->get('/informes/tareas')->assertOk()->assertSee('Logística ('.$this->evento->nombre_evento.')');
});

test('otra organización no las ve', function () {
    $ajeno = User::factory()->deOrganizacion($this->otra)->conRol(Rol::AdministradorOrganizacion)->create();

    $this->actingAs($ajeno)->get($this->url)->assertNotFound();
    $this->actingAs($ajeno)->get('/informes/tareas')->assertOk()->assertDontSee('Logística')->assertDontSee($this->evento->nombre_evento);
});
