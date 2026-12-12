<?php

use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;

/**
 * Gestión de tarifas desde el detalle del plan (D1 con pestañas, L2 anidado).
 * La denegación a un usuario de organización se prueba en Base/AutorizacionPlataformaTest.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);

    // El catálogo de modalidades tal como lo siembra producción (la suite no lo siembra).
    foreach ([1, 2, 3, 4] as $modalidad) {
        PlanTarifa::factory()->modalidad($modalidad)->make();
    }
});

function tarifaDe(Plan $plan, int $modalidad, ?string $precio): PlanTarifa
{
    return PlanTarifa::factory()->modalidad($modalidad)->create(['id_plan' => $plan->id_plan, 'precio' => $precio]);
}

test('un visitante no ve las tarifas', function () {
    auth()->logout();

    $this->get(route('planes.tarifas.index', $this->plan))->assertRedirect(route('login'));
    $this->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 2])->assertRedirect(route('login'));
    expect(PlanTarifa::count())->toBe(0);
});

describe('el detalle D1 y sus pestañas', function () {
    test('el detalle y las tarifas comparten encabezado y marcan su pestaña actual', function () {
        $datos = $this->get(route('planes.show', $this->plan))->assertOk()->getContent();
        $tarifas = $this->get(route('planes.tarifas.index', $this->plan))->assertOk()->getContent();

        foreach ([$datos, $tarifas] as $html) {
            expect($html)->toContain('aria-label="Secciones del plan"')
                ->toContain('<h1 class="text-2xl font-bold">Estándar</h1>');
        }

        expect(preg_match_all('#<a href="[^"]*" class="tab"\s+aria-current="page"\s*>(\w+)</a>#', $datos, $a))->toBe(1)
            ->and($a[1][0])->toBe('Datos');
        expect(preg_match_all('#<a href="[^"]*" class="tab"\s+aria-current="page"\s*>(\w+)</a>#', $tarifas, $b))->toBe(1)
            ->and($b[1][0])->toBe('Tarifas');
    });

    test('las pestañas son enlaces a rutas, sin JS', function () {
        $html = $this->get(route('planes.show', $this->plan))->getContent();

        expect($html)->toContain('href="'.route('planes.show', $this->plan).'" class="tab"')
            ->toContain('href="'.route('planes.tarifas.index', $this->plan).'" class="tab"');
    });

    test('el listado de tarifas es L2: sin un segundo h1', function () {
        $html = $this->get(route('planes.tarifas.index', $this->plan))->getContent();

        expect(substr_count($html, '<h1'))->toBe(1);
    });
});

describe('el listado', function () {
    test('muestra las tarifas del plan y no las de otro', function () {
        tarifaDe($this->plan, 2, '49.90');
        tarifaDe(Plan::factory()->create(['nombre_plan' => 'Otro']), 3, '99.00');

        $this->get(route('planes.tarifas.index', $this->plan))
            ->assertSee('Mensual')
            ->assertDontSee('Anual')
            ->assertSee('Mostrando 1–1 de 1');
    });

    test('un precio nulo se muestra como «Por definir», el cero como L 0.00 y nunca vacío', function () {
        tarifaDe($this->plan, 1, '0');
        tarifaDe($this->plan, 2, null);
        tarifaDe($this->plan, 3, '1250.5');

        $html = $this->get(route('planes.tarifas.index', $this->plan))->getContent();

        $region = substr($html, strpos($html, 'data-list-region'));

        expect($region)->toContain('Por definir')->toContain('L 0.00')->toContain('L 1,250.50')
            ->and(substr_count($region, 'Por definir'))->toBe(1)
            ->and($region)->toMatch('#cell-empty">\s*Por definir#');
    });

    test('busca por modalidad, filtra por precio y pagina', function () {
        tarifaDe($this->plan, 2, null);
        tarifaDe($this->plan, 3, '10');

        $this->get(route('planes.tarifas.index', [$this->plan, 'q' => 'anu']))->assertSee('Anual')->assertDontSee('Mensual');
        $this->get(route('planes.tarifas.index', [$this->plan, 'con_precio' => '0']))->assertSee('Mensual')->assertDontSee('Anual');
        $this->get(route('planes.tarifas.index', [$this->plan, 'con_precio' => '1']))->assertSee('Anual')->assertDontSee('Mensual');
        $this->get(route('planes.tarifas.index', [$this->plan, 'per_page' => 10]))->assertSee('Mostrando 1–2 de 2');
        $this->get(route('planes.tarifas.index', [$this->plan, 'q' => 'zzz']))->assertSee('Ninguna tarifa coincide');
    });

    test('con precio incluye el cero: gratis no es por definir', function () {
        tarifaDe($this->plan, 1, '0');

        $this->get(route('planes.tarifas.index', [$this->plan, 'con_precio' => '1']))->assertSee('L 0.00');
        $this->get(route('planes.tarifas.index', [$this->plan, 'con_precio' => '0']))->assertSee('Ninguna tarifa coincide');
    });

    test('los parámetros fuera de dominio se rechazan: redirección en la web, 422 en AJAX', function (array $parametros) {
        $ruta = route('planes.tarifas.index', $this->plan);

        $this->from($ruta)->get(route('planes.tarifas.index', [$this->plan, ...$parametros]))->assertRedirect($ruta)->assertSessionHasErrors();
        $this->get(route('planes.tarifas.index', [$this->plan, ...$parametros]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    })->with([
        'con_precio inválido' => [['con_precio' => 'quizás']],
        'búsqueda larga' => [['q' => str_repeat('a', 101)]],
        'página en cero' => [['page' => 0]],
    ]);

    test('las tarifas borradas no aparecen', function () {
        tarifaDe($this->plan, 2, null);
        tarifaDe($this->plan, 3, '10')->delete();

        $this->get(route('planes.tarifas.index', $this->plan))->assertSee('Mensual')->assertDontSee('Anual');
    });

    test('cumple el contrato de listado con su propia región y la consulta ordena por id', function () {
        tarifaDe($this->plan, 2, null);
        DB::enableQueryLog();

        $html = $this->get(route('planes.tarifas.index', [$this->plan, 'q' => 'a']))->getContent();

        expect($html)->toContain('data-region="lista-tarifas"')->toContain('id="lista-tarifas"')
            ->and(substr_count($html, 'data-list-status'))->toBe(1);

        $sql = collect(DB::getQueryLog())->pluck('query')->first(fn (string $s) => str_contains($s, 'from `plan_tarifas`') && str_contains($s, 'limit'));
        expect($sql)->toContain('order by `id_tarifa` asc');

        $parcial = $this->get(route('planes.tarifas.index', $this->plan), ['X-Requested-With' => 'XMLHttpRequest'])->getContent();
        expect($parcial)->not->toContain('<html')->not->toContain('data-list-form')->toContain('<table');

        $this->get(route('planes.tarifas.index', [$this->plan, 'per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });

    test('buscar «0» filtra: un texto que PHP considera falso sigue siendo un texto', function () {
        tarifaDe($this->plan, 2, null);

        $this->get(route('planes.tarifas.index', [$this->plan, 'q' => '0']))->assertSee('Ninguna tarifa coincide');
    });

    test('el plan en la papelera y el plan inexistente dan 404, y tampoco hay listado global', function () {
        tarifaDe($this->plan, 2, null);
        $this->plan->delete();

        $this->get(route('planes.tarifas.index', $this->plan->id_plan))->assertNotFound();
        $this->get('/planes/9999/tarifas')->assertNotFound();
        $this->get('/tarifas')->assertNotFound();
    });
});

describe('crear', function () {
    test('el formulario ofrece solo las modalidades que el plan aún no tiene', function () {
        tarifaDe($this->plan, 2, null);
        tarifaDe($this->plan, 3, null)->delete(); // en la papelera: el UNIQUE igual la cuenta

        $html = $this->get(route('planes.tarifas.create', $this->plan))->assertOk()->getContent();

        expect($html)->toContain('>Gratuito<')->toContain('>Por evento<')
            ->not->toContain('>Mensual<')->not->toContain('>Anual<');
    });

    test('con todas las modalidades usadas lo dice y no ofrece formulario', function () {
        foreach ([1, 2, 3, 4] as $m) {
            tarifaDe($this->plan, $m, null);
        }

        $this->get(route('planes.tarifas.create', $this->plan))
            ->assertSee('ya tiene una tarifa en cada modalidad')
            ->assertDontSee('Guardar tarifa');
        $this->get(route('planes.tarifas.index', $this->plan))->assertDontSee('Nueva tarifa');
    });

    test('guarda con precio y deja el plan de la ruta, no del cuerpo', function () {
        $otro = Plan::factory()->create();
        tarifaDe($otro, 1, null);

        $this->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 1, 'precio' => '25.5', 'id_plan' => $otro->id_plan, 'created_by' => 999])
            ->assertRedirect(route('planes.tarifas.index', $this->plan))
            ->assertSessionHas('ok');

        $tarifa = PlanTarifa::where('id_plan', $this->plan->id_plan)->firstOrFail();
        expect($tarifa->precio)->toBe('25.50')
            ->and($tarifa->created_by)->toBe($this->superadmin->id)
            ->and(PlanTarifa::where('id_plan', $otro->id_plan)->count())->toBe(1);
    });

    test('dejar el precio en blanco la guarda por definir, no en cero', function () {
        $this->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 2, 'precio' => ''])->assertSessionHasNoErrors();

        expect(PlanTarifa::where('id_plan', $this->plan->id_plan)->first()->precio)->toBeNull();
    });

    test('un precio cero se guarda como cero', function () {
        $this->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 1, 'precio' => '0']);

        expect(PlanTarifa::where('id_plan', $this->plan->id_plan)->first()->precio)->toBe('0.00');
    });

    test('rechaza lo inválido, conserva lo escrito y no escribe nada', function (array $datos, string $campo) {
        $this->from(route('planes.tarifas.create', $this->plan))
            ->post(route('planes.tarifas.store', $this->plan), $datos)
            ->assertRedirect(route('planes.tarifas.create', $this->plan));

        $this->get(route('planes.tarifas.create', $this->plan))
            ->assertSee('id="'.$campo.'-error"', false)
            ->assertSee('aria-invalid="true"', false);

        expect(PlanTarifa::where('id_plan', $this->plan->id_plan)->count())->toBe(0);
    })->with([
        'sin modalidad' => [['precio' => '10'], 'id_modalidad'],
        'modalidad inexistente' => [['id_modalidad' => 999, 'precio' => '10'], 'id_modalidad'],
        'precio negativo' => [['id_modalidad' => 2, 'precio' => '-1'], 'precio'],
        'precio con tres decimales' => [['id_modalidad' => 2, 'precio' => '1.234'], 'precio'],
        'precio que no es número' => [['id_modalidad' => 2, 'precio' => 'barato'], 'precio'],
        'precio fuera de rango' => [['id_modalidad' => 2, 'precio' => '100000000'], 'precio'],
    ]);
});

describe('editar', function () {
    test('el formulario trae el precio actual y muestra la modalidad como texto fijo', function () {
        $tarifa = tarifaDe($this->plan, 3, '120');

        $html = $this->get(route('planes.tarifas.edit', [$this->plan, $tarifa]))->assertOk()->getContent();

        expect($html)->toContain('value="120.00"')->toContain('Anual')->not->toContain('name="id_modalidad"');
    });

    test('cambia el precio y registra al actor, sin tocar plan ni modalidad', function () {
        $tarifa = tarifaDe($this->plan, 3, null);
        $otro = User::factory()->superadministrador()->create();

        $this->actingAs($otro)
            ->put(route('planes.tarifas.update', [$this->plan, $tarifa]), ['precio' => '75', 'id_modalidad' => 1, 'id_plan' => 999])
            ->assertRedirect(route('planes.tarifas.index', $this->plan))
            ->assertSessionHas('ok');

        $tarifa->refresh();
        expect($tarifa->precio)->toBe('75.00')->and($tarifa->id_modalidad)->toBe(3)
            ->and($tarifa->id_plan)->toBe($this->plan->id_plan)
            ->and($tarifa->updated_by)->toBe($otro->id);
    });

    test('vaciar el precio lo devuelve a por definir', function () {
        $tarifa = tarifaDe($this->plan, 3, '50');

        $this->put(route('planes.tarifas.update', [$this->plan, $tarifa]), ['precio' => '']);

        expect($tarifa->refresh()->precio)->toBeNull();
    });

    test('rechaza un precio inválido y no cambia nada', function () {
        $tarifa = tarifaDe($this->plan, 3, '50');

        $this->put(route('planes.tarifas.update', [$this->plan, $tarifa]), ['precio' => '-5'])->assertSessionHasErrors('precio');

        expect($tarifa->refresh()->precio)->toBe('50.00');
    });

    test('una tarifa de otro plan no se alcanza por este plan', function () {
        $ajena = tarifaDe(Plan::factory()->create(), 3, '50');

        $this->get(route('planes.tarifas.edit', [$this->plan, $ajena]))->assertNotFound();
        $this->put(route('planes.tarifas.update', [$this->plan, $ajena]), ['precio' => '1'])->assertNotFound();

        expect($ajena->refresh()->precio)->toBe('50.00');
    });

    test('una tarifa borrada no se puede editar', function () {
        $tarifa = tarifaDe($this->plan, 3, '50');
        $tarifa->delete();

        $this->get(route('planes.tarifas.edit', [$this->plan, $tarifa->id_tarifa]))->assertNotFound();
    });
});

test('el listado y el formulario cumplen el contrato de accesibilidad: cada control con su label', function () {
    $tarifa = tarifaDe($this->plan, 3, '50');

    foreach ([route('planes.tarifas.index', $this->plan), route('planes.tarifas.create', $this->plan), route('planes.tarifas.edit', [$this->plan, $tarifa])] as $ruta) {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$this->get($ruta)->getContent());
        $xp = new DOMXPath($dom);

        foreach ($xp->query('//input[not(@type="hidden") and not(@type="submit")] | //select | //textarea') as $control) {
            $id = $control->getAttribute('id');
            expect($id)->not->toBe('', "control sin id en $ruta");
            expect($xp->query('//label[@for="'.$id.'"]')->length)->toBe(1, "falta el label de #$id en $ruta");
        }
    }
});

test('el riel marca Planes como actual en las tarifas', function () {
    $html = $this->get(route('planes.tarifas.index', $this->plan))->getContent();

    expect($html)->toContain('data-tip="Planes"')->toContain('aria-current="page"');
});

test('la política deja gestionar tarifas al Superadministrador', function () {
    expect($this->superadmin->can('create', PlanTarifa::class))->toBeTrue()
        ->and($this->superadmin->can('update', tarifaDe($this->plan, 2, null)))->toBeTrue();
});
