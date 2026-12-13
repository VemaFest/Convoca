<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Factories\ParticipanteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    // Lo que se prueba acá no es el límite del plan: se fija sin límite para no heredar el que sortee la fábrica.
    $this->orgA->plan->update(['max_participantes' => null]);
    $this->orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    ParticipanteFactory::asegurarSexo(1);
    ParticipanteFactory::asegurarSexo(2);
    $this->actingAs($this->organizadorA);
});

function datosDeParticipante(array $cambios = []): array
{
    return array_merge([
        'nombres' => 'Ana María', 'apellidos' => 'Paz López', 'identidad' => '0801199900001', 'correo_electronico' => 'ana@x.test',
        'telefono' => '9999-0000', 'fecha_nacimiento' => '2001-05-20', 'id_sexo' => 2,
    ], $cambios);
}

describe('crear', function () {
    it('registra en la organización del usuario', function () {
        $this->post(route('participantes.store'), datosDeParticipante(['id_organizacion' => $this->orgB->getKey()]))
            ->assertSessionHas('ok', 'Participante «Ana María Paz López» registrado.');

        $fila = DB::table('participantes')->first();
        expect($fila->id_organizacion)->toBe($this->orgA->getKey())->and($fila->created_by)->toBe($this->organizadorA->id);
    });

    it('bastan nombres, apellidos y sexo, y varios sin identidad ni correo no chocan', function () {
        $minimo = ['nombres' => 'Luis', 'apellidos' => 'Mejía', 'id_sexo' => 1, 'identidad' => '', 'correo_electronico' => ''];

        $this->post(route('participantes.store'), $minimo)->assertSessionHasNoErrors();
        $this->post(route('participantes.store'), $minimo)->assertSessionHasNoErrors();

        expect(DB::table('participantes')->whereNull('identidad')->whereNull('correo_electronico')->count())->toBe(2);
    });

    it('valida', function (array $cambios, string $campo) {
        $this->post(route('participantes.store'), datosDeParticipante($cambios))->assertSessionHasErrors($campo);

        expect(DB::table('participantes')->count())->toBe(0);
    })->with([
        'sin nombres' => [['nombres' => ''], 'nombres'],
        'sin apellidos' => [['apellidos' => ''], 'apellidos'],
        'sin sexo' => [['id_sexo' => ''], 'id_sexo'],
        'sexo que no existe' => [['id_sexo' => 9], 'id_sexo'],
        'correo inválido' => [['correo_electronico' => 'ana'], 'correo_electronico'],
        'nace mañana' => [['fecha_nacimiento' => '2999-01-01'], 'fecha_nacimiento'],
        'identidad larga' => [['identidad' => str_repeat('1', 21)], 'identidad'],
    ]);

    it('no repite identidad ni correo en la organización, ni contra la papelera, pero sí entre organizaciones', function () {
        $this->actingAs($this->superadmin);
        Participante::factory()->deOrganizacion($this->orgB)->create(['identidad' => '0801199900001', 'correo_electronico' => 'ana@x.test']);
        $this->actingAs($this->organizadorA);

        $this->post(route('participantes.store'), datosDeParticipante())->assertSessionHasNoErrors();
        $this->post(route('participantes.store'), datosDeParticipante(['correo_electronico' => 'otra@x.test']))
            ->assertSessionHasErrors(['identidad' => 'Ya existe un participante con esa identidad en tu organización.']);
        DB::table('participantes')->where('id_organizacion', $this->orgA->getKey())->update(['deleted_at' => now()]);
        $this->post(route('participantes.store'), datosDeParticipante(['identidad' => '']))
            ->assertSessionHasErrors(['correo_electronico' => 'Ya existe un participante con ese correo en la papelera; restauralo en vez de crear otro.']);
    });

    it('Registro de entrada no crea', function () {
        $this->actingAs($this->registroA)->get(route('participantes.create'))->assertForbidden();
        $this->actingAs($this->registroA)->post(route('participantes.store'), datosDeParticipante())->assertForbidden();
    });
});

/** Los apellidos que trae la tabla, en su orden. */
function participantesListados(array $parametros = []): array
{
    return test()->get(route('participantes.index', $parametros))->assertOk()->viewData('participantes')->pluck('apellidos')->all();
}

describe('listado', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $de = Participante::factory()->deOrganizacion($this->orgA);
        $de->create(['nombres' => 'Luis', 'apellidos' => 'Zelaya', 'identidad' => '0601', 'correo_electronico' => 'luis@x.test', 'id_sexo' => 1]);
        $de->create(['nombres' => 'Ana', 'apellidos' => 'Paz', 'identidad' => '0801', 'correo_electronico' => 'ana_p@x.test', 'id_sexo' => 2]);
        $de->create(['nombres' => 'Berta', 'apellidos' => 'Paz', 'identidad' => null, 'correo_electronico' => null, 'id_sexo' => 2]);
        Participante::factory()->deOrganizacion($this->orgB)->create(['nombres' => 'Ana', 'apellidos' => 'Ajena', 'identidad' => '0801']);
        $this->actingAs($this->organizadorA);
    });

    it('ordena por apellidos y nombres, solo los de la organización', function () {
        expect($this->get(route('participantes.index'))->viewData('participantes')->pluck('nombres')->all())->toBe(['Ana', 'Berta', 'Luis']);
        assertEnLista($this->get(route('participantes.index')), 'Paz, Ana', '0801', 'Sin identidad', 'luis@x.test')
            ->assertDontSee('Ajena')->assertSee('Mostrando 1–3 de 3');
    });

    it('busca por nombre, apellido, nombre completo, identidad o correo, sin salirse de la organización', function (string $texto, array $esperados) {
        expect(participantesListados(['q' => $texto]))->toBe($esperados);
    })->with([
        'apellido' => ['zela', ['Zelaya']],
        'nombre completo' => ['ana paz', ['Paz']],
        'identidad repetida en otra organización' => ['0801', ['Paz']],
        'correo' => ['luis@', ['Zelaya']],
        'guion bajo literal' => ['_', ['Paz']],
        'porcentaje literal' => ['%', []],
    ]);

    it('filtra por sexo y por fecha de registro', function () {
        DB::table('participantes')->where('apellidos', 'Zelaya')->update(['created_at' => '2020-01-15 10:00:00']);

        expect(participantesListados(['sexo' => 2]))->toBe(['Paz', 'Paz'])
            ->and(participantesListados(['desde' => '2020-01-15', 'hasta' => '2020-01-15']))->toBe(['Zelaya']);
    });

    it('pagina conservando filtros; AJAX recibe solo la tabla', function () {
        $pagina = $this->get(route('participantes.index', ['q' => 'a', 'per_page' => 10]))->viewData('participantes');
        expect($pagina->url(2))->toContain('q=a')->toContain('per_page=10');

        $this->get(route('participantes.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertDontSee('<html', false);
        $this->get(route('participantes.index', ['per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    });

    it('Registro de entrada busca, sin botón de crear', function () {
        $this->actingAs($this->registroA)->get(route('participantes.index', ['q' => 'Paz']))
            ->assertOk()->assertSee('Paz, Ana')->assertDontSee(route('participantes.create'), false);
    });
});

describe('ver y editar', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz', 'identidad' => '0801', 'telefono' => null]);
        $this->otro = Participante::factory()->deOrganizacion($this->orgA)->create(['identidad' => '0601']);
        $this->ajeno = Participante::factory()->deOrganizacion($this->orgB)->create();
        $this->actingAs($this->organizadorA);
    });

    it('muestra el detalle y el formulario', function () {
        $this->travelTo('2027-03-10');

        $this->get(route('participantes.show', $this->ana))->assertOk()->assertSee('27 años')->assertSee('15/01/2000')->assertSee('Sin dato');
        $this->get(route('participantes.edit', $this->ana))->assertOk()->assertSee('value="2000-01-15"', false);
    });

    it('guarda conservando su identidad y no toma la de otro', function () {
        $this->put(route('participantes.update', $this->ana), datosDeParticipante(['identidad' => '0801']))->assertSessionHas('ok');
        $this->put(route('participantes.update', $this->ana), datosDeParticipante(['identidad' => '0601']))->assertSessionHasErrors('identidad');

        $fila = DB::table('participantes')->where('id_participante', $this->ana->getKey())->first();
        expect($fila->identidad)->toBe('0801')->and($fila->nombres)->toBe('Ana María')->and($fila->updated_by)->toBe($this->organizadorA->id);
    });

    it('Registro de entrada no ve el detalle ni edita, y lo ajeno es 404', function () {
        $this->actingAs($this->registroA)->get(route('participantes.show', $this->ana))->assertForbidden();
        $this->actingAs($this->registroA)->get(route('participantes.edit', $this->ana))->assertForbidden();
        $this->actingAs($this->registroA)->put(route('participantes.update', $this->ana), datosDeParticipante())->assertForbidden();
        $this->actingAs($this->adminA)->get(route('participantes.show', $this->ajeno))->assertNotFound();
        $this->actingAs($this->adminA)->put(route('participantes.update', $this->ajeno), datosDeParticipante())->assertNotFound();
    });
});

describe('eliminar y papelera', function () {
    beforeEach(function () {
        $this->actingAs($this->superadmin);
        $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
        $this->ajeno = Participante::factory()->deOrganizacion($this->orgB)->create(['apellidos' => 'Ajena']);
        DB::table('participantes')->where('id_participante', $this->ajeno->getKey())->update(['deleted_at' => now()]);
        $this->actingAs($this->adminA);
    });

    it('borra suave, lo lista en la papelera y lo restaura', function () {
        $this->delete(route('participantes.destroy', $this->ana))->assertSessionHas('ok');
        assertEnLista($this->get(route('participantes.papelera')), 'Paz, Ana')->assertDontSee('Ajena')->assertSee('Mostrando 1–1 de 1');
        $this->post(route('participantes.restaurar', $this->ana))->assertSessionHas('ok');

        expect(DB::table('participantes')->where('id_participante', $this->ana->getKey())->value('deleted_at'))->toBeNull();
    });

    it('eliminar, la papelera y restaurar son solo del Administrador, y lo ajeno es 404', function () {
        $this->actingAs($this->registroA)->delete(route('participantes.destroy', $this->ana))->assertForbidden();
        $this->actingAs($this->organizadorA)->get(route('participantes.eliminar', $this->ana))->assertForbidden();
        $this->actingAs($this->organizadorA)->delete(route('participantes.destroy', $this->ana))->assertForbidden();
        $this->actingAs($this->organizadorA)->get(route('participantes.index'))->assertDontSee(route('participantes.eliminar', $this->ana), false);
        $this->actingAs($this->adminA)->delete(route('participantes.destroy', $this->ana))->assertSessionHas('ok');
        $this->actingAs($this->organizadorA)->get(route('participantes.papelera'))->assertForbidden();
        $this->actingAs($this->organizadorA)->post(route('participantes.restaurar', $this->ana))->assertForbidden();
        $this->actingAs($this->adminA)->post(route('participantes.restaurar', $this->ajeno))->assertNotFound();
    });
});

it('respeta el límite de participantes del plan, también al restaurar (RN-08)', function () {
    $this->actingAs($this->superadmin);
    $this->orgA->plan->update(['max_participantes' => 1, 'nombre_plan' => 'Mínimo']);
    $borrado = Participante::factory()->deOrganizacion($this->orgA)->create();
    DB::table('participantes')->update(['deleted_at' => now()]);
    Participante::factory()->deOrganizacion($this->orgB)->create();
    $this->actingAs($this->adminA);

    // El de la papelera y el de otra organización no cuentan.
    $this->post(route('participantes.store'), datosDeParticipante())->assertSessionHasNoErrors();
    $this->get(route('participantes.create'))->assertSee('permite hasta 1 participante(s)');
    $this->post(route('participantes.store'), datosDeParticipante(['identidad' => '', 'correo_electronico' => '']))->assertSessionHasErrors('plan');
    $this->post(route('participantes.restaurar', $borrado))->assertSessionHas('error');

    expect(DB::table('participantes')->where('id_organizacion', $this->orgA->getKey())->whereNull('deleted_at')->count())->toBe(1);
});
