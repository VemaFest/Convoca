<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\TipoEvento;
use App\Models\User;
use Database\Seeders\RolesSeeder;

/**
 * Las confirmaciones (Eliminar, Suspender) en el diálogo: el mismo mecanismo que los formularios (DialogoTest), con dos
 * casos propios: el borrado bloqueado por una regla de negocio y la página sin lista (eliminar un plan desde su detalle).
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->org = Organizacion::factory()->create();
    $this->adminOrg = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->plan = Plan::factory()->create();
    $this->tarifa = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $this->plan->id_plan]);
    $this->tipo = TipoEvento::factory()->deOrganizacion($this->org)->create();
    $this->actingAs($this->superadmin);
});

function confirmaciones(): array
{
    return [
        'plan' => [fn () => route('planes.eliminar', test()->plan), '¿Eliminar «'],
        'tarifa' => [fn () => route('planes.tarifas.eliminar', [test()->plan, test()->tarifa]), '¿Eliminar la tarifa «'],
        'organización (eliminar)' => [fn () => route('organizaciones.eliminar', test()->org), '¿Eliminar «'],
        'organización (suspender)' => [fn () => route('organizaciones.suspender', test()->org), '¿Suspender «'],
    ];
}

test('la confirmación es el fragmento con la cabecera y la página con su h1 sin ella', function (Closure $url, string $titulo) {
    $pantalla = $url();

    $this->withHeaders(['X-Dialogo' => parse_url($pantalla, PHP_URL_PATH)])->get($pantalla)
        ->assertOk()
        ->assertSee('data-dialogo-contenido', false)
        ->assertSee($titulo, false)
        ->assertSee('data-dialogo-cerrar', false)
        ->assertDontSee('<html', false)
        ->assertDontSee('<h1', false);

    $this->withoutHeader('X-Dialogo')->get($pantalla)->assertOk()->assertSee('<h1', false)->assertDontSee('data-dialogo-contenido', false);
})->with(fn () => confirmaciones());

test('un plan que usa una organización muestra el bloqueo en el diálogo, sin botón de eliminar', function () {
    $this->org->forceFill(['id_plan' => $this->plan->id_plan, 'id_modalidad' => $this->tarifa->id_modalidad])->saveQuietly();
    $pantalla = route('planes.eliminar', $this->plan);

    $this->withHeaders(['X-Dialogo' => parse_url($pantalla, PHP_URL_PATH)])->get($pantalla)
        ->assertOk()->assertSee('No se puede eliminar')->assertSee('Volver')->assertDontSee('btn-danger', false);
});

describe('el envío de una confirmación', function () {
    it('eliminar un tipo desde su lista: 204 con el mensaje y sin dejar el flash', function () {
        $this->actingAs($this->adminOrg);
        $respuesta = $this->withHeaders(['X-Dialogo' => '/configuracion/tipos-evento/'.$this->tipo->id_tipo_evento.'/eliminar'])
            ->delete(route('tipos-evento.destroy', $this->tipo));

        $respuesta->assertNoContent()->assertHeader('X-Dialogo-Tipo', 'ok')->assertSessionMissing('ok');
        expect(rawurldecode($respuesta->headers->get('X-Dialogo-Mensaje')))->toContain('papelera');
        expect(TipoEvento::find($this->tipo->id_tipo_evento))->toBeNull();
    });

    it('suspender una organización desde su lista: 204 con el mensaje', function () {
        $respuesta = $this->withHeaders(['X-Dialogo' => '/organizaciones/'.$this->org->id_organizacion.'/suspender'])
            ->patch(route('organizaciones.estado', $this->org), ['activa' => '0']);

        $respuesta->assertNoContent()->assertHeader('X-Dialogo-Tipo', 'ok');
        expect($this->org->fresh()->activa)->toBeFalse();
    });

    it('una regla de negocio que rechaza el borrado se cierra con el mensaje en rojo y nada se elimina', function () {
        // El diálogo se abrió cuando nada usaba el plan; entre tanto una organización lo tomó (una carrera real).
        $this->org->forceFill(['id_plan' => $this->plan->id_plan, 'id_modalidad' => $this->tarifa->id_modalidad])->saveQuietly();

        $respuesta = $this->withHeaders(['X-Dialogo' => '/planes/'.$this->plan->id_plan.'/eliminar'])->delete(route('planes.destroy', $this->plan));

        $respuesta->assertNoContent()->assertHeader('X-Dialogo-Tipo', 'error')->assertSessionMissing('error');
        expect(rawurldecode($respuesta->headers->get('X-Dialogo-Mensaje')))->not->toBe('')
            ->and(Plan::find($this->plan->id_plan))->not->toBeNull();
    });

    it('sin la cabecera el rechazo sigue siendo la redirección con su aviso en rojo', function () {
        $this->org->forceFill(['id_plan' => $this->plan->id_plan, 'id_modalidad' => $this->tarifa->id_modalidad])->saveQuietly();

        $this->from(route('planes.show', $this->plan))->delete(route('planes.destroy', $this->plan))->assertRedirect()->assertSessionHas('error');
    });

    it('desde una página sin lista el 204 dice adónde ir y deja el mensaje para esa página', function () {
        $respuesta = $this->withHeaders(['X-Dialogo' => '/planes/'.$this->plan->id_plan.'/eliminar', 'X-Dialogo-Sin-Lista' => '1'])
            ->delete(route('planes.destroy', $this->plan));

        $respuesta->assertNoContent()->assertHeader('X-Dialogo-Destino', route('planes.index'))->assertHeaderMissing('X-Dialogo-Mensaje')->assertSessionHas('ok');
        expect(Plan::find($this->plan->id_plan))->toBeNull();
    });

    it('con lista que refrescar no hay destino: el mensaje viaja en la cabecera', function () {
        $this->withHeaders(['X-Dialogo' => '/planes/'.$this->plan->id_plan.'/tarifas/'.$this->tarifa->id_tarifa.'/eliminar'])
            ->delete(route('planes.tarifas.destroy', [$this->plan, $this->tarifa]))
            ->assertNoContent()->assertHeaderMissing('X-Dialogo-Destino')->assertHeader('X-Dialogo-Tipo', 'ok');
    });
});

describe('autorización y aislamiento', function () {
    it('un usuario de organización no abre la confirmación de una organización ni de un plan', function () {
        $this->actingAs($this->adminOrg);

        foreach ([route('organizaciones.eliminar', $this->org), route('planes.eliminar', $this->plan)] as $url) {
            $this->withHeaders(['X-Dialogo' => parse_url($url, PHP_URL_PATH)])->get($url)->assertForbidden();
        }
    });

    it('un tipo de evento de otra organización no se confirma ni se elimina desde el diálogo', function () {
        $otra = Organizacion::factory()->create();
        $ajeno = TipoEvento::factory()->deOrganizacion($otra)->create();
        $this->actingAs($this->adminOrg);
        $cabecera = ['X-Dialogo' => '/configuracion/tipos-evento/'.$ajeno->id_tipo_evento.'/eliminar'];

        $this->withHeaders($cabecera)->get(route('tipos-evento.eliminar', $ajeno))->assertNotFound();
        $this->withHeaders($cabecera)->delete(route('tipos-evento.destroy', $ajeno))->assertNotFound();
    });
});

test('los enlaces de Eliminar y Suspender de los listados abren el diálogo', function () {
    $html = $this->get(route('organizaciones.index'))->getContent();
    expect($html)->toContain('/eliminar" class="btn-link" data-dialogo')->and($html)->toContain('/suspender" class="btn-link" data-dialogo');

    expect($this->get(route('planes.tarifas.index', $this->plan))->getContent())->toContain('/eliminar" class="btn-link" data-dialogo');

    $this->actingAs($this->adminOrg);
    expect($this->get(route('tipos-evento.index'))->getContent())->toContain('/eliminar" class="btn-link" data-dialogo');
});

test('el JS avisa al servidor cuando la página no tiene lista y obedece el destino que éste le da', function () {
    $js = file_get_contents(resource_path('js/dialogo.js'));

    expect($js)->toContain("document.querySelector('[data-list-region]') ? {} : { 'X-Dialogo-Sin-Lista': '1' }")
        ->and($js)->toContain("respuesta.headers.get('X-Dialogo-Destino')")
        ->and($js)->toContain('window.location.replace(url)')
        ->and($js)->toContain("error: 'alert alert-danger mb-4'");
});

test('el JS no cancela el envío antes de decidir si lo atiende: un action de otro origen lo resuelve el navegador', function () {
    $js = file_get_contents(resource_path('js/dialogo.js'));
    $envio = substr($js, strpos($js, 'async function alEnviar'));

    // preventDefault() después de la guarda de origen: si se cancela primero y luego se descarta, el botón queda muerto.
    expect(strpos($envio, 'url.origin !== window.location.origin'))->toBeInt()
        ->and(strpos($envio, 'evento.preventDefault()'))->toBeGreaterThan(strpos($envio, 'url.origin !== window.location.origin'));

    // abrir(): su guarda de origen degrada a la página, no a un descarte silencioso.
    $abrir = substr($js, strpos($js, 'async function abrir'), 700);
    expect($abrir)->toContain('if (url.origin !== window.location.origin) return irALaPagina(url);');
});
