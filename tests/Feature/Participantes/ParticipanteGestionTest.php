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
