<?php

use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/**
 * El formulario pide el par plan–modalidad en un solo selector alimentado de `plan_tarifas`
 * (RF-M0-04). El valor es «id_plan-id_modalidad» y la petición lo parte en las dos columnas.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class); // el primer administrador (RN-29) necesita su rol
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->gratuito = PlanTarifa::factory()->modalidad(1)->create(['id_plan' => Plan::factory()->create(['nombre_plan' => 'Gratuito'])->id_plan, 'precio' => '0.00']);
    $this->estandar = Plan::factory()->create(['nombre_plan' => 'Estándar']);
    $this->mensual = PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $this->estandar->id_plan, 'precio' => '500.00']);
    $this->anual = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $this->estandar->id_plan, 'precio' => null]);
});

function datosConPar(string $par, array $cambios = []): array
{
    return array_merge([
        'nombre_organizacion' => 'Iglesia Central', 'slug' => 'iglesia-central', 'activa' => '1',
        'plan_tarifa' => $par,
    ] + datosDelAdministrador(), $cambios);
}

describe('el selector', function () {
    test('ofrece solo los pares que existen, con el precio o «por definir»', function () {
        $html = $this->get(route('organizaciones.create'))->assertOk()->getContent();

        expect($html)->toContain('<option value="'.$this->mensual->valorDelPar().'"')
            ->toContain('Estándar · Mensual — L 500.00')
            ->toContain('Estándar · Anual — por definir')
            ->not->toContain('Gratuito · Mensual')
            ->not->toContain('name="id_modalidad"')
            ->not->toContain('name="id_plan"');
    });

    test('«Gratuito · Gratuito» se lee «Gratuito» a secas, sin precio', function () {
        $html = $this->get(route('organizaciones.create'))->getContent();

        expect($html)->toMatch('#<option value="'.preg_quote($this->gratuito->valorDelPar(), '#').'"[^>]*>Gratuito</option>#');
    });

    test('no ofrece las tarifas en la papelera ni las de un plan en la papelera', function () {
        $this->anual->delete();
        $otro = Plan::factory()->create(['nombre_plan' => 'Retirado']);
        PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $otro->id_plan]);
        $otro->delete();

        $html = $this->get(route('organizaciones.create'))->getContent();

        expect($html)->not->toContain('Estándar · Anual')->not->toContain('Retirado');
    });

    test('las etiquetas salen de PlanTarifa::etiqueta()', function () {
        expect($this->mensual->load(['plan', 'modalidad'])->etiqueta())->toBe('Estándar · Mensual — L 500.00')
            ->and($this->anual->load(['plan', 'modalidad'])->etiqueta())->toBe('Estándar · Anual — por definir')
            ->and($this->gratuito->load(['plan', 'modalidad'])->etiqueta())->toBe('Gratuito');
    });
});

describe('la petición parte el par en las dos columnas', function () {
    test('crea la organización con el plan y la modalidad del par', function () {
        $this->post(route('organizaciones.store'), datosConPar($this->anual->valorDelPar()))->assertRedirect(route('organizaciones.index'));

        $organizacion = Organizacion::firstOrFail();
        expect($organizacion->id_plan)->toBe($this->estandar->id_plan)->and($organizacion->id_modalidad)->toBe(3);
    });

    test('el par manda sobre los campos sueltos que lleguen junto a él', function () {
        $this->post(route('organizaciones.store'), datosConPar($this->mensual->valorDelPar(), ['id_plan' => $this->gratuito->id_plan, 'id_modalidad' => 1]))->assertRedirect();

        expect(Organizacion::firstOrFail()->id_modalidad)->toBe(2);
    });

    test('un par mal formado o inexistente se rechaza con el error del selector, sin crear nada', function () {
        foreach (['', 'abc', '2', '2-', '-3', '2-3-4', '9999-1', $this->estandar->id_plan.'-1'] as $par) {
            $this->post(route('organizaciones.store'), datosConPar($par))->assertSessionHasErrors();
        }

        // Con el par bien formado pegado a basura, tampoco: la expresión tiene que abarcar toda la cadena.
        foreach (['x'.$this->mensual->valorDelPar(), $this->mensual->valorDelPar().'x', $this->mensual->valorDelPar().'-9'] as $par) {
            $this->post(route('organizaciones.store'), datosConPar($par))->assertSessionHasErrors();
        }

        expect(Organizacion::count())->toBe(0);
    });

    test('un par mal formado no se rescata con los campos sueltos que lleguen: se rechaza igual', function () {
        $this->post(route('organizaciones.store'), datosConPar('basura', ['id_plan' => $this->estandar->id_plan, 'id_modalidad' => 2]))->assertSessionHasErrors('id_plan');

        expect(Organizacion::count())->toBe(0);
    });

    test('un par que no existe como tarifa dice qué hacer', function () {
        $this->post(route('organizaciones.store'), datosConPar($this->estandar->id_plan.'-1'))->assertSessionHasErrors('id_modalidad');

        expect(session('errors')->first('id_modalidad'))->toContain('no tiene una tarifa en esa modalidad');
    });

    test('la API sigue aceptando los dos campos sueltos', function () {
        $this->postJson('/api/organizaciones', ['nombre_organizacion' => 'API', 'slug' => 'api', 'id_plan' => $this->estandar->id_plan, 'id_modalidad' => 2, 'activa' => true] + datosDelAdministrador())->assertCreated();
    });
});

describe('edición con el par actual', function () {
    test('el formulario marca el par actual', function () {
        $organizacion = Organizacion::factory()->deTarifa($this->mensual)->create();

        expect($this->get(route('organizaciones.edit', $organizacion))->getContent())->toMatch('#<option value="'.preg_quote($this->mensual->valorDelPar(), '#').'" selected#');
    });

    test('si la tarifa se mandó a la papelera después, el formulario sigue ofreciendo el par actual, marcado como retirada', function () {
        $organizacion = Organizacion::factory()->deTarifa($this->mensual)->create();
        // RN-23 impide borrar la tarifa mientras alguien la use: se deja en la papelera por debajo, como si ya lo estuviera.
        DB::table('plan_tarifas')->where('id_tarifa', $this->mensual->id_tarifa)->update(['deleted_at' => now()]);

        $html = $this->get(route('organizaciones.edit', $organizacion))->getContent();

        expect($html)->toMatch('#<option value="'.preg_quote($this->mensual->valorDelPar(), '#').'" selected>Estándar · Mensual — L 500.00 \(retirada\)</option>#');
    });

    test('cambiarle el nombre a una organización con la tarifa retirada no falla', function () {
        $organizacion = Organizacion::factory()->deTarifa($this->mensual)->create(['nombre_organizacion' => 'Vieja']);
        DB::table('plan_tarifas')->where('id_tarifa', $this->mensual->id_tarifa)->update(['deleted_at' => now()]);

        $this->put(route('organizaciones.update', $organizacion), ['nombre_organizacion' => 'Nueva', 'plan_tarifa' => $this->mensual->valorDelPar()])
            ->assertRedirect(route('organizaciones.index'))->assertSessionHasNoErrors();

        expect($organizacion->fresh()->nombre_organizacion)->toBe('Nueva');
    });

    test('cambiar a OTRA tarifa retirada sigue rechazándose: solo el par actual se exime', function () {
        $organizacion = Organizacion::factory()->deTarifa($this->mensual)->create();
        $this->anual->delete();

        $this->put(route('organizaciones.update', $organizacion), ['nombre_organizacion' => 'X', 'plan_tarifa' => $this->anual->valorDelPar()])->assertSessionHasErrors('id_modalidad');

        expect($organizacion->fresh()->id_modalidad)->toBe(2);
    });

    test('cambiar de par vigente funciona', function () {
        $organizacion = Organizacion::factory()->deTarifa($this->mensual)->create();

        $this->put(route('organizaciones.update', $organizacion), ['nombre_organizacion' => 'X', 'plan_tarifa' => $this->anual->valorDelPar()])->assertRedirect();

        expect($organizacion->fresh()->id_modalidad)->toBe(3);
    });
});
