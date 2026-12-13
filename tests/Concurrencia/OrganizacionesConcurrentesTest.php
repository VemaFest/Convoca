<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use App\Services\OrganizacionService;
use App\Services\PlanService;
use App\Services\PlanTarifaService;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $this->org = Organizacion::factory()->create();
    $this->tarifa = PlanTarifa::factory()->create(); // otro plan, sin organizaciones
    $this->alPlanNuevo = ['id_plan' => $this->tarifa->id_plan, 'id_modalidad' => $this->tarifa->id_modalidad];
    $this->retirar = fn (string $cual) => $cual === 'plan'
        ? app(PlanService::class)->eliminar(Plan::findOrFail($this->tarifa->id_plan))
        : app(PlanTarifaService::class)->eliminar(PlanTarifa::findOrFail($this->tarifa->getKey()));
});

/** Ninguna organización fuera de la papelera está en un plan o una tarifa borrados (RN-09). */
function sinPlanesBorradosEnUso(): void
{
    $rotas = DB::table('organizaciones as o')
        ->join('planes as p', 'p.id_plan', '=', 'o.id_plan')
        ->join('plan_tarifas as t', fn ($union) => $union->on('t.id_plan', '=', 'o.id_plan')->on('t.id_modalidad', '=', 'o.id_modalidad'))
        ->whereNull('o.deleted_at')
        ->where(fn ($q) => $q->whereNotNull('p.deleted_at')->orWhereNotNull('t.deleted_at'))
        ->count();

    expect($rotas)->toBe(0);
}

it('borrar: no quita un plan o una tarifa al que otra petición está mudando una organización', function (string $cual) {
    mientrasOtraPeticion(
        fn () => app(OrganizacionService::class)->actualizar(Organizacion::findOrFail($this->org->getKey()), $this->alPlanNuevo),
        fn () => ($this->retirar)($cual),
        'count(*)',
    );

    sinPlanesBorradosEnUso();
})->with(['plan', 'tarifa']);

it('restaurar: no vuelve a un plan o una tarifa que se borra a la vez', function (string $cual) {
    DB::table('organizaciones')->where('id_organizacion', $this->org->getKey())->update($this->alPlanNuevo + ['deleted_at' => now()]);

    mientrasOtraPeticion(
        fn () => ($this->retirar)($cual),
        fn () => app(OrganizacionService::class)->restaurar(Organizacion::withTrashed()->findOrFail($this->org->getKey())),
        $cual === 'plan' ? 'from `planes`' : 'from `plan_tarifas`',
    );

    sinPlanesBorradosEnUso();
})->with(['plan', 'tarifa']);

it('crear y editar: no entran a un plan o una tarifa que se borra a la vez', function (string $operacion, string $cual) {
    mientrasOtraPeticion(
        fn () => ($this->retirar)($cual),
        fn () => $operacion === 'editar'
            ? app(OrganizacionService::class)->actualizar(Organizacion::findOrFail($this->org->getKey()), $this->alPlanNuevo)
            : app(OrganizacionService::class)->crear($this->alPlanNuevo + ['nombre_organizacion' => 'Nueva', 'slug' => 'nueva', 'admin_name' => 'Ana']),
    );

    sinPlanesBorradosEnUso();
})->with(['crear', 'editar'])->with(['plan', 'tarifa']);

it('crear y editar: rechazan un plan o una tarifa borrados después de validar el formulario', function (string $operacion, string $cual) {
    $comoLlego = Organizacion::findOrFail($this->org->getKey());
    ($this->retirar)($cual);

    expect(fn () => $operacion === 'editar'
        ? app(OrganizacionService::class)->actualizar($comoLlego, $this->alPlanNuevo)
        : app(OrganizacionService::class)->crear($this->alPlanNuevo + ['nombre_organizacion' => 'Nueva', 'slug' => 'nueva', 'admin_name' => 'Ana']))
        ->toThrow(ValidationException::class);

    sinPlanesBorradosEnUso();
})->with(['crear', 'editar'])->with(['plan', 'tarifa']);
