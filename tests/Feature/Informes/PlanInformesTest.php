<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use App\Services\Informes\Informes;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/** Los informes solo con un plan que los incluya (RF-M8-10, RN-20). Los paneles no dependen del plan. */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($this->super);

    $this->org = Organizacion::factory()->create();
    DB::table('planes')->update(['incluye_informes' => false]);
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
});

test('sin el plan no hay informes, ni en pantalla, ni descargados, ni por la API', function () {
    $this->actingAs($this->admin);
    foreach (array_keys(Informes::CLASES) as $informe) {
        $this->get("/informes/{$informe}")->assertForbidden();
        $this->get("/informes/{$informe}?formato=xlsx")->assertForbidden();
    }

    auth()->forgetGuards();
    Sanctum::actingAs($this->admin);
    foreach (array_keys(Informes::CLASES) as $informe) {
        $this->getJson("/api/informes/{$informe}")->assertForbidden();
    }
});

test('el panel sigue, sin el enlace a informes', function () {
    $this->actingAs($this->admin)->get('/inicio')->assertOk()->assertDontSee(route('informes.inscripciones'));

    DB::table('planes')->update(['incluye_informes' => true]);
    $this->actingAs($this->admin)->get('/inicio')->assertOk()->assertSee(route('informes.inscripciones'));
});

test('tampoco el Superadministrador, actuando en esa organización', function () {
    $this->actingAs($this->super)->withSession([Inquilino::SESION => $this->org->getKey()])->get('/informes/pagos')->assertForbidden();
});
