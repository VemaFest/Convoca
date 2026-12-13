<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

it('la papelera de pagos no muestra los activos', function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    InscripcionFactory::asegurarEstado(1);
    PagoFactory::asegurarMetodo(1);
    $pago = Pago::factory()->create(['referencia' => 'ANULADO']);
    $inscripcion = DB::table('pagos')->value('id_inscripcion');
    $org = Organizacion::findOrFail(DB::table('participantes')->value('id_organizacion'));
    $admin = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->actingAs($admin);
    (new Pago)->forceFill(['id_inscripcion' => $inscripcion, 'monto' => 1, 'fecha_pago' => now()->toDateString(), 'referencia' => 'ACTIVO'])->save();
    Pago::findOrFail($pago->getKey())->delete();

    $referencias = $this->get(route('inscripciones.pagos.papelera', $inscripcion))->assertOk()->viewData('pagos')->pluck('referencia')->all();

    expect($referencias)->toBe(['ANULADO']);
});
