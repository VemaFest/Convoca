<?php

use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Borrado suave y papelera de organizaciones. La denegación a un usuario de organización se prueba en
 * Base/AutorizacionPlataformaTest.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
    $this->organizacion = Organizacion::factory()->deTarifa($this->tarifa)->create(['nombre_organizacion' => 'Iglesia Central', 'slug' => 'central']);
});

function enPapelera(Organizacion $organizacion): Organizacion
{
    $organizacion->delete();

    return $organizacion;
}

describe('eliminar', function () {
    test('la confirmación pregunta antes de borrar, no borra y avisa que el slug queda reservado', function () {
        $this->get(route('organizaciones.eliminar', $this->organizacion))
            ->assertOk()
            ->assertSee('¿Eliminar «Iglesia Central»?')
            ->assertSee('Pasa a la papelera')
            ->assertSee('queda reservado')
            ->assertSee(route('organizaciones.destroy', $this->organizacion))
            ->assertSee('name="_method" value="DELETE"', false);

        expect($this->organizacion->refresh()->trashed())->toBeFalse();
    });

    test('borrar la manda a la papelera y registra quién lo hizo', function () {
        $otro = User::factory()->superadministrador()->create();
        $this->actingAs($otro);

        $this->delete(route('organizaciones.destroy', $this->organizacion))
            ->assertRedirect(route('organizaciones.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('organizaciones', ['id_organizacion' => $this->organizacion->id_organizacion]);
        $borrada = Organizacion::withTrashed()->find($this->organizacion->id_organizacion);
        expect($borrada->trashed())->toBeTrue()->and($borrada->deleted_by)->toBe($otro->id);
    });

    test('es un borrado suave: conserva el logo, el plan y los demás datos', function () {
        $this->organizacion->logo_path = 'logos/x.png';
        $this->organizacion->fecha_vencimiento = '2027-06-30';
        $this->organizacion->save();

        $this->delete(route('organizaciones.destroy', $this->organizacion));

        $borrada = Organizacion::onlyTrashed()->findOrFail($this->organizacion->id_organizacion);
        expect($borrada->logo_path)->toBe('logos/x.png')->and($borrada->id_plan)->toBe($this->tarifa->id_plan)
            ->and($borrada->fecha_vencimiento->toDateString())->toBe('2027-06-30')->and($borrada->slug)->toBe('central');
    });

    test('desaparece del listado y su slug sigue reservado', function () {
        $this->delete(route('organizaciones.destroy', $this->organizacion));

        $this->get(route('organizaciones.index'))->assertDontSee('Mostrando')->assertSee('Todavía no hay organizaciones');

        $this->post(route('organizaciones.store'), [
            'nombre_organizacion' => 'Usurpadora', 'slug' => 'central',
            'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => 2,
        ])->assertSessionHasErrors('slug');
    });

    test('borrar una ya borrada o inexistente da 404', function () {
        enPapelera($this->organizacion);

        $this->delete(route('organizaciones.destroy', $this->organizacion->id_organizacion))->assertNotFound();
        $this->delete(route('organizaciones.destroy', 9999))->assertNotFound();
        $this->get(route('organizaciones.eliminar', $this->organizacion->id_organizacion))->assertNotFound();
    });

    test('un visitante no puede borrar ni restaurar', function () {
        auth()->logout();

        $this->get(route('organizaciones.eliminar', $this->organizacion))->assertRedirect(route('login'));
        $this->delete(route('organizaciones.destroy', $this->organizacion))->assertRedirect(route('login'));
        $this->post(route('organizaciones.restaurar', $this->organizacion))->assertRedirect(route('login'));
        $this->get(route('organizaciones.papelera'))->assertRedirect(route('login'));
        expect($this->organizacion->refresh()->trashed())->toBeFalse();
    });

    test('el listado ofrece el enlace Eliminar y el de la papelera', function () {
        $this->get(route('organizaciones.index'))
            ->assertSee(route('organizaciones.eliminar', $this->organizacion), false)
            ->assertSee(route('organizaciones.papelera'), false);
    });
});

describe('la papelera', function () {
    test('lista solo las borradas, con su plan y la fecha', function () {
        enPapelera($this->organizacion);
        Organizacion::factory()->deTarifa($this->tarifa)->create(['nombre_organizacion' => 'Activa Viva', 'slug' => 'viva']);

        $this->get(route('organizaciones.papelera'))
            ->assertOk()
            ->assertSee('Papelera de organizaciones')
            ->assertSee('Iglesia Central')
            ->assertSee($this->tarifa->plan->nombre_plan)
            ->assertDontSee('Activa Viva')
            ->assertSee('Mostrando 1–1 de 1')
            ->assertSee(route('organizaciones.restaurar', $this->organizacion), false);
    });

    test('está vacía cuando no hay borradas', function () {
        $this->get(route('organizaciones.papelera'))->assertSee('La papelera está vacía');
    });

    test('busca por nombre o slug y filtra por plan y estado', function () {
        $otra = PlanTarifa::factory()->modalidad(3)->create();
        enPapelera($this->organizacion);
        enPapelera(Organizacion::factory()->deTarifa($otra)->inactiva()->create(['nombre_organizacion' => 'Colegio Norte', 'slug' => 'norte']));

        $this->get(route('organizaciones.papelera', ['q' => 'norte']))->assertSee('Colegio Norte')->assertDontSee('Iglesia Central');
        $this->get(route('organizaciones.papelera', ['id_plan' => $otra->id_plan]))->assertSee('Colegio Norte')->assertDontSee('Iglesia Central');
        $this->get(route('organizaciones.papelera', ['activa' => '0']))->assertSee('Colegio Norte')->assertDontSee('Iglesia Central');
        $this->get(route('organizaciones.papelera', ['q' => 'zzz']))->assertSee('Ninguna organización de la papelera coincide');
    });

    test('pagina conservando los filtros y ordena por id', function () {
        foreach (range(1, 12) as $n) {
            enPapelera(Organizacion::factory()->deTarifa($this->tarifa)->create(['nombre_organizacion' => "Org $n", 'slug' => "org-$n"]));
        }
        DB::enableQueryLog();

        $html = $this->get(route('organizaciones.papelera', ['q' => 'Org', 'per_page' => 10]))->assertSee('Mostrando 1–10 de 12')->getContent();

        $listado = collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_contains($sql, 'from `organizaciones`') && str_contains($sql, 'limit'));
        expect($listado)->toContain('order by `id_organizacion` asc')->toContain('`deleted_at` is not null');

        preg_match('#<nav class="pagination".*?</nav>#s', $html, $nav);
        preg_match_all('#href="([^"]+)"#', $nav[0], $enlaces);
        foreach ($enlaces[1] as $enlace) {
            expect(html_entity_decode($enlace))->toContain('q=Org')->toContain('per_page=10');
        }
    });

    test('una petición AJAX devuelve solo la parcial y un parámetro inválido da 422', function () {
        enPapelera($this->organizacion);

        $html = $this->get(route('organizaciones.papelera'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->getContent();
        expect($html)->not->toContain('<html')->not->toContain('data-list-form')->toContain('Iglesia Central');

        $this->get(route('organizaciones.papelera', ['per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });

    test('cumple el contrato de estructura de isc305', function () {
        enPapelera($this->organizacion);

        $html = $this->get(route('organizaciones.papelera'))->getContent();

        expect(substr_count($html, 'data-list-status'))->toBe(1)
            ->and($html)->toContain('data-region="lista-organizaciones-papelera"')->toContain('id="lista-organizaciones-papelera"');
        expect(strpos($html, 'data-list-status'))->toBeLessThan(strpos($html, 'data-list-region'));
    });

    test('muestra una organización borrada aunque su plan se haya borrado después', function () {
        enPapelera($this->organizacion);
        $this->tarifa->delete();
        $this->tarifa->plan->delete();

        $this->get(route('organizaciones.papelera'))->assertOk()->assertSee('Iglesia Central')->assertSee($this->tarifa->plan->nombre_plan);
    });
});

describe('restaurar', function () {
    test('la devuelve al listado con el aviso', function () {
        enPapelera($this->organizacion);

        $this->post(route('organizaciones.restaurar', $this->organizacion->id_organizacion))
            ->assertRedirect(route('organizaciones.index'))
            ->assertSessionHas('ok');

        expect($this->organizacion->refresh()->trashed())->toBeFalse();
        $this->get(route('organizaciones.index'))->assertSee('Iglesia Central');
    });

    test('restaurar una que ya estaba activa avisa y no cambia nada', function () {
        $this->post(route('organizaciones.restaurar', $this->organizacion))
            ->assertRedirect(route('organizaciones.index'))
            ->assertSessionHas('aviso', 'Esa organización ya estaba activa.');
    });

    test('una inexistente da 404', function () {
        $this->post(route('organizaciones.restaurar', 9999))->assertNotFound();
    });

    test('no se restaura si su plan está en la papelera', function () {
        enPapelera($this->organizacion);
        $this->tarifa->delete();
        $this->tarifa->plan->delete();

        $this->from(route('organizaciones.papelera'))->post(route('organizaciones.restaurar', $this->organizacion->id_organizacion))
            ->assertRedirect(route('organizaciones.papelera'))
            ->assertSessionHas('error');

        expect(session('error'))->toContain('su plan')->toContain('papelera')->and(Organizacion::onlyTrashed()->count())->toBe(1);
    });

    test('no se restaura si la tarifa de su pareja está en la papelera', function () {
        enPapelera($this->organizacion);
        $this->tarifa->delete();

        $this->post(route('organizaciones.restaurar', $this->organizacion->id_organizacion))->assertSessionHas('error');

        expect(session('error'))->toContain('ya no ofrece la modalidad')->toContain('Mensual')->and(Organizacion::onlyTrashed()->count())->toBe(1);
    });

    test('se restaura cuando el plan y la tarifa vuelven', function () {
        enPapelera($this->organizacion);
        $this->tarifa->delete();
        $this->tarifa->restore();

        $this->post(route('organizaciones.restaurar', $this->organizacion->id_organizacion))->assertSessionHas('ok');

        expect($this->organizacion->refresh()->trashed())->toBeFalse();
    });
});

describe('no se borra un plan ni una tarifa que una organización usa', function () {
    test('un plan con organizaciones no se puede eliminar, y el mensaje dice cuántas', function () {
        Organizacion::factory()->deTarifa($this->tarifa)->create(['slug' => 'segunda']);
        $plan = $this->tarifa->plan;

        $this->from(route('planes.eliminar', $plan))->delete(route('planes.destroy', $plan))
            ->assertRedirect(route('planes.eliminar', $plan))
            ->assertSessionHas('error');

        expect(session('error'))->toContain('lo usan 2 organizaciones')->and($plan->refresh()->trashed())->toBeFalse();
    });

    test('con una sola organización el mensaje va en singular', function () {
        $plan = $this->tarifa->plan;

        $this->delete(route('planes.destroy', $plan));

        expect(session('error'))->toContain('lo usa 1 organización');
    });

    test('la confirmación del plan avisa y no ofrece el botón de eliminar', function () {
        $plan = $this->tarifa->plan;

        $this->get(route('planes.eliminar', $plan))
            ->assertOk()->assertSee('No se puede eliminar')->assertSee('lo usa 1 organización')
            ->assertDontSee('name="_method" value="DELETE"', false);
    });

    test('suspendidas también cuentan: siguen usando el plan', function () {
        $this->organizacion->update(['activa' => false]);

        $this->delete(route('planes.destroy', $this->tarifa->plan))->assertSessionHas('error');
    });

    test('las organizaciones en la papelera no cuentan', function () {
        enPapelera($this->organizacion);

        $this->delete(route('planes.destroy', $this->tarifa->plan))->assertSessionHas('ok');

        expect($this->tarifa->plan->refresh()->trashed())->toBeTrue();
    });

    test('un plan que otra organización no usa se borra aunque haya organizaciones en otros planes', function () {
        $libre = Plan::factory()->create();

        $this->delete(route('planes.destroy', $libre))->assertSessionHas('ok');

        expect($libre->refresh()->trashed())->toBeTrue();
    });

    test('una tarifa usada no se puede eliminar, y el mensaje dice cuántas', function () {
        $plan = $this->tarifa->plan;

        $this->delete(route('planes.tarifas.destroy', [$plan, $this->tarifa]))->assertSessionHas('error');

        expect(session('error'))->toContain('la usa 1 organización')->toContain('Mensual')->and($this->tarifa->refresh()->trashed())->toBeFalse();
    });

    test('la confirmación de la tarifa avisa y no ofrece el botón de eliminar', function () {
        $this->get(route('planes.tarifas.eliminar', [$this->tarifa->plan, $this->tarifa]))
            ->assertOk()->assertSee('No se puede eliminar')
            ->assertDontSee('name="_method" value="DELETE"', false);
    });

    test('una tarifa hermana, de otra modalidad del mismo plan, sí se puede eliminar', function () {
        $anual = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $this->tarifa->id_plan]);

        $this->delete(route('planes.tarifas.destroy', [$this->tarifa->plan, $anual]))->assertSessionHas('ok');

        expect($anual->refresh()->trashed())->toBeTrue();
    });

    test('la misma modalidad en otro plan no queda bloqueada por esta organización', function () {
        $otra = PlanTarifa::factory()->modalidad(2)->create();

        $this->delete(route('planes.tarifas.destroy', [$otra->plan, $otra]))->assertSessionHas('ok');
    });

    test('eliminada la organización, la tarifa vuelve a poder eliminarse', function () {
        enPapelera($this->organizacion);

        $this->delete(route('planes.tarifas.destroy', [$this->tarifa->plan, $this->tarifa]))->assertSessionHas('ok');
    });
});
