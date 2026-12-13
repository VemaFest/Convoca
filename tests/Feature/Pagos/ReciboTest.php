<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\User;
use App\Services\ReciboService;
use Database\Factories\InscripcionFactory;
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * RF-M3-20.
 */
beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    InscripcionFactory::asegurarEstado(1);
    PagoFactory::asegurarMetodo(1);
    $this->primero = Pago::factory()->create(['monto' => 100, 'referencia' => '<b>REF</b>']);
    $inscripcion = DB::table('pagos')->value('id_inscripcion');
    DB::table('inscripciones')->update(['monto' => 500]);
    $org = Organizacion::findOrFail(DB::table('participantes')->value('id_organizacion'));
    $org->nombre_organizacion = 'Iglesia El Camino';
    $org->logo_path = UploadedFile::fake()->image('logo.png', 20, 20)->store('logos', 'public');
    $org->save();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->registro = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->ajeno = User::factory()->deOrganizacion(Organizacion::factory()->create())->conRol(Rol::AdministradorOrganizacion)->create();
    $this->actingAs($this->organizador);
    $abonar = function (string $monto) use ($inscripcion): Pago {
        $pago = new Pago(['monto' => $monto, 'fecha_pago' => now()->toDateString()]);
        $pago->id_inscripcion = $inscripcion;
        $pago->save();

        return $pago;
    };
    $this->segundo = $abonar('150');
    $this->tercero = $abonar('50');
    $this->saldo = fn (Pago $pago) => app(ReciboService::class)->datos($pago->fresh())['saldo'];
});

it('entrega un PDF', function () {
    $respuesta = $this->get(route('pagos.recibo', $this->primero))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    expect($respuesta->getContent())->toStartWith('%PDF-')
        ->and($respuesta->headers->get('Content-Disposition'))->toContain("recibo-{$this->primero->getKey()}.pdf");
});

it('lleva organización, evento, participante, monto, método y saldo, con el texto escapado', function () {
    $datos = app(ReciboService::class)->datos($this->segundo->fresh());
    $html = view('pagos.recibo', $datos)->render();

    expect($html)->toContain('Iglesia El Camino', $datos['inscripcion']->evento->nombre_evento, $datos['inscripcion']->participante->nombres)
        ->toContain('L 150.00', 'Efectivo', 'L 250.00', 'data:image/png;base64,');
    expect(view('pagos.recibo', app(ReciboService::class)->datos($this->primero->fresh()))->render())->toContain('&lt;b&gt;REF')->not->toContain('<b>REF');
});

it('el saldo es el que quedó con ese pago, sin contar los anulados', function () {
    expect(($this->saldo)($this->primero))->toBe('400.00')
        ->and(($this->saldo)($this->segundo))->toBe('250.00')
        ->and(($this->saldo)($this->tercero))->toBe('200.00');

    $this->segundo->delete();

    expect(($this->saldo)($this->tercero))->toBe('350.00');
});

it('un pago anulado no tiene recibo', function () {
    $this->segundo->delete();

    $this->get(route('pagos.recibo', $this->segundo))->assertNotFound();
});

it('el de otra organización es 404 y Registro de entrada no lo ve', function () {
    $this->actingAs($this->ajeno)->get(route('pagos.recibo', $this->primero))->assertNotFound();
    $this->actingAs($this->registro)->get(route('pagos.recibo', $this->primero))->assertForbidden();
});
