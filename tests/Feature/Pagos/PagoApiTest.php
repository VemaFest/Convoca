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
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    InscripcionFactory::asegurarEstado(EstadoInscripcion::CONFIRMADA);
    PagoFactory::asegurarMetodo(1);
    $org = Organizacion::factory()->create();
    $otra = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->registro = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->ajeno = User::factory()->deOrganizacion($otra)->conRol(Rol::AdministradorOrganizacion)->create();
    $evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create();
    $this->inscripcion = Inscripcion::factory()->deEvento($evento)
        ->deParticipante(Participante::factory()->deOrganizacion($org)->create())->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    DB::table('inscripciones')->update(['monto' => 500]);
    Sanctum::actingAs($this->organizador);
    $this->lista = "/api/inscripciones/{$this->inscripcion->getKey()}/pagos";
    $this->crear = fn (array $mas = []) => $this->postJson($this->lista, $mas + ['monto' => '200.00', 'fecha_pago' => now()->toDateString(), 'id_metodo_pago' => 1]);
});

it('registra, muestra y lista sin exponer la ruta del archivo ni la auditoría', function () {
    $respuesta = ($this->crear)(['comprobante' => UploadedFile::fake()->image('a.png')])->assertCreated()
        ->assertJsonPath('data.monto', '200.00')
        ->assertJsonPath('data.metodo', 'Efectivo')
        ->assertJsonMissingPath('data.comprobante_path')
        ->assertJsonMissingPath('data.created_by');
    $id = $respuesta->json('data.id_pago');

    expect($respuesta->json('data.comprobante_url'))->toEndWith("/api/pagos/{$id}/comprobante");
    $this->getJson("/api/pagos/{$id}")->assertOk()->assertJsonPath('data.id_pago', $id);
    $this->getJson($this->lista)->assertOk()->assertJsonCount(1, 'data');
    $this->get("/api/pagos/{$id}/comprobante")->assertOk();
    $this->get("/api/pagos/{$id}/recibo")->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('el tope responde 422', function () {
    ($this->crear)();

    ($this->crear)(['monto' => '400.00'])->assertUnprocessable()->assertJsonValidationErrors(['monto' => 'El saldo es de L 300.00']);
});

it('anula, lista la papelera y restaura', function () {
    $id = ($this->crear)()->json('data.id_pago');
    Sanctum::actingAs($this->admin);

    $this->deleteJson("/api/pagos/{$id}")->assertNoContent();
    $this->getJson("/api/pagos/{$id}")->assertNotFound();
    $this->get("/api/pagos/{$id}/recibo")->assertNotFound();
    $this->getJson($this->lista.'/papelera')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("/api/pagos/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson("/api/pagos/{$id}/restaurar")->assertNotFound();
});

it('lo de otra organización es 404', function (string $metodo, string $ruta) {
    $id = ($this->crear)(['comprobante' => UploadedFile::fake()->image('a.png')])->json('data.id_pago');
    Sanctum::actingAs($this->ajeno);

    $this->json($metodo, str_replace(['{p}', '{i}'], [$id, $this->inscripcion->getKey()], $ruta))->assertNotFound();
})->with([
    ['GET', '/api/pagos/{p}'],
    ['DELETE', '/api/pagos/{p}'],
    ['GET', '/api/pagos/{p}/recibo'],
    ['GET', '/api/pagos/{p}/comprobante'],
    ['POST', '/api/pagos/{p}/restaurar'],
    ['GET', '/api/inscripciones/{i}/pagos'],
    ['POST', '/api/inscripciones/{i}/pagos'],
    ['GET', '/api/inscripciones/{i}/pagos/papelera'],
]);

it('Registro de entrada no tiene acceso a pagos', function (string $metodo, string $ruta) {
    $id = ($this->crear)(['comprobante' => UploadedFile::fake()->image('a.png')])->json('data.id_pago');
    Sanctum::actingAs($this->registro);

    $this->json($metodo, str_replace(['{p}', '{i}'], [$id, $this->inscripcion->getKey()], $ruta), ['monto' => '1', 'fecha_pago' => now()->toDateString(), 'id_metodo_pago' => 1])->assertForbidden();
})->with([
    ['GET', '/api/pagos/{p}'],
    ['DELETE', '/api/pagos/{p}'],
    ['GET', '/api/pagos/{p}/recibo'],
    ['GET', '/api/pagos/{p}/comprobante'],
    ['GET', '/api/inscripciones/{i}/pagos'],
    ['POST', '/api/inscripciones/{i}/pagos'],
    ['GET', '/api/inscripciones/{i}/pagos/papelera'],
]);

it('el Organizador no anula, ni ve la papelera, ni restaura', function () {
    $id = ($this->crear)()->json('data.id_pago');

    $this->deleteJson("/api/pagos/{$id}")->assertForbidden();
    $this->getJson($this->lista.'/papelera')->assertForbidden();
    Sanctum::actingAs($this->admin);
    $this->deleteJson("/api/pagos/{$id}");
    Sanctum::actingAs($this->organizador);
    $this->postJson("/api/pagos/{$id}/restaurar")->assertForbidden();
});
