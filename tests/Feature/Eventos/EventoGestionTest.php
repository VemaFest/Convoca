<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Models\User;
use App\Services\EventoService;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Gestión de eventos de la organización (RF-M1-04 a RF-M1-07).
 */
beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create(['nombre_organizacion' => 'Org A', 'slug' => 'org-a']);
    $this->orgB = Organizacion::factory()->create(['nombre_organizacion' => 'Org B', 'slug' => 'org-b']);
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->participanteA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Participante)->create();
    $this->retiroA = TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Retiro']);
    $this->retiroB = TipoEvento::factory()->deOrganizacion($this->orgB)->create(['nombre_tipo_evento' => 'Tipo de B']);
    $this->salonA = Sede::factory()->deOrganizacion($this->orgA)->create(['nombre_sede' => 'Salón central']);
    $this->salonB = Sede::factory()->deOrganizacion($this->orgB)->create(['nombre_sede' => 'Salón de B']);
    (new EstadoEvento)->forceFill(['id_estado_evento' => EstadoEvento::BORRADOR, 'nombre_estado_evento' => 'Borrador'])->save();
    Auth::forgetGuards();
});

function eventoValido(array $cambios = []): array
{
    return array_merge([
        'nombre_evento' => 'Retiro anual', 'descripcion' => 'Tres días', 'id_tipo_evento' => test()->retiroA->getKey(),
        'id_sede' => test()->salonA->getKey(), 'fecha_inicio' => '2027-03-10T08:00', 'fecha_fin' => '2027-03-12T17:00',
        'cupo' => '120', 'costo' => '350.50',
    ], $cambios);
}

function filaDeEvento(string $nombre = 'Retiro anual'): ?object
{
    return DB::table('eventos')->where('nombre_evento', $nombre)->first();
}

describe('crear', function () {
    it('el Administrador y el Organizador ven el formulario; los demás roles, no', function (string $propiedad, int $estado) {
        $this->actingAs($this->{$propiedad})->get(route('eventos.create'))->assertStatus($estado);
    })->with([['adminA', 200], ['organizadorA', 200], ['registroA', 403], ['participanteA', 403]]);

    it('un rol sin permiso tampoco crea enviando el formulario', function () {
        $this->actingAs($this->registroA)->post(route('eventos.store'), eventoValido())->assertForbidden();

        expect(filaDeEvento())->toBeNull();
    });

    it('el Superadministrador sin organización en la que actuar es invitado a entrar a una', function () {
        $this->actingAs($this->superadmin)->get(route('eventos.create'))->assertRedirect(route('organizaciones.index'));
    });

    it('los selectores solo ofrecen tipos y sedes activos de la organización (RF-M1-07)', function () {
        $this->actingAs($this->adminA);
        TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Tipo borrado'])->delete();
        Sede::factory()->deOrganizacion($this->orgA)->create(['nombre_sede' => 'Sede borrada'])->delete();

        $respuesta = $this->get(route('eventos.create'))->assertOk();

        expect($respuesta->viewData('tipos')->all())->toBe([$this->retiroA->getKey() => 'Retiro'])
            ->and($respuesta->viewData('sedes')->all())->toBe([$this->salonA->getKey() => 'Salón central']);
    });

    it('nace en Borrador y en la organización del usuario, aunque la petición mande otra cosa', function () {
        $this->actingAs($this->organizadorA)
            ->post(route('eventos.store'), eventoValido([
                'id_organizacion' => $this->orgB->id_organizacion, 'id_estado_evento' => EstadoEvento::ABIERTO,
                'logo_path' => '../../.env', 'created_by' => 999,
            ]))
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        $fila = filaDeEvento();
        expect($fila->id_organizacion)->toBe($this->orgA->id_organizacion)
            ->and($fila->id_estado_evento)->toBe(EstadoEvento::BORRADOR)
            ->and($fila->logo_path)->toBeNull()
            ->and($fila->created_by)->toBe($this->organizadorA->id)
            ->and($fila->fecha_inicio)->toBe('2027-03-10 08:00:00')
            ->and($fila->fecha_fin)->toBe('2027-03-12 17:00:00')
            ->and($fila->cupo)->toBe(120)
            ->and($fila->costo)->toBe('350.50');
    });

    it('admite sin sede, sin límite de cupo y gratuito (RF-M1-06)', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['id_sede' => '', 'cupo' => '', 'costo' => '0', 'descripcion' => '']))
            ->assertSessionHasNoErrors();

        $fila = filaDeEvento();
        expect($fila->id_sede)->toBeNull()->and($fila->cupo)->toBeNull()->and($fila->costo)->toBe('0.00')->and($fila->descripcion)->toBeNull();
    });

    it('acepta los bordes: termina cuando empieza y cupo de una persona', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['fecha_fin' => '2027-03-10T08:00', 'cupo' => '1']))
            ->assertSessionHasNoErrors();
    });

    it('valida fechas, cupo y costo (RF-M1-05)', function (array $cambios, string $campo) {
        $this->actingAs($this->adminA)->post(route('eventos.store'), eventoValido($cambios))->assertSessionHasErrors($campo);

        expect(DB::table('eventos')->count())->toBe(0);
    })->with([
        'sin nombre' => [['nombre_evento' => ''], 'nombre_evento'],
        'nombre largo' => [['nombre_evento' => str_repeat('a', 151)], 'nombre_evento'],
        'termina antes' => [['fecha_fin' => '2027-03-10T07:59'], 'fecha_fin'],
        'sin inicio' => [['fecha_inicio' => ''], 'fecha_inicio'],
        'sin fin' => [['fecha_fin' => ''], 'fecha_fin'],
        'fecha ilegible' => [['fecha_inicio' => 'mañana'], 'fecha_inicio'],
        'día que no existe' => [['fecha_inicio' => '2027-02-30T08:00'], 'fecha_inicio'],
        'cupo cero' => [['cupo' => '0'], 'cupo'],
        'cupo con decimales' => [['cupo' => '2.5'], 'cupo'],
        'cupo enorme' => [['cupo' => '99999999999'], 'cupo'],
        'sin costo' => [['costo' => ''], 'costo'],
        'costo negativo' => [['costo' => '-1'], 'costo'],
        'costo con tres decimales' => [['costo' => '1.005'], 'costo'],
        'costo que no cabe' => [['costo' => '100000000'], 'costo'],
    ]);

    it('rechaza el tipo y la sede de otra organización, borrados o inexistentes (RN-01)', function (string $campo, Closure $valor) {
        $this->actingAs($this->adminA);
        $id = $valor();

        $this->post(route('eventos.store'), eventoValido([$campo => $id]))->assertSessionHasErrors($campo);

        expect(DB::table('eventos')->count())->toBe(0);
    })->with([
        'tipo ajeno' => ['id_tipo_evento', fn () => test()->retiroB->getKey()],
        'sede ajena' => ['id_sede', fn () => test()->salonB->getKey()],
        'tipo borrado' => ['id_tipo_evento', fn () => tap(test()->retiroA)->delete()->getKey()],
        'sede borrada' => ['id_sede', fn () => tap(test()->salonA)->delete()->getKey()],
        'tipo inexistente' => ['id_tipo_evento', fn () => 999999],
    ]);

    it('guarda el logo en el disco público con su ruta', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['logo' => UploadedFile::fake()->image('afiche.png')]))
            ->assertSessionHasNoErrors();

        $ruta = filaDeEvento()->logo_path;
        expect($ruta)->toStartWith(EventoService::CARPETA_LOGOS.'/');
        Storage::disk('public')->assertExists($ruta);
    });

    it('un archivo que no es imagen no se guarda', function () {
        $this->actingAs($this->adminA)
            ->post(route('eventos.store'), eventoValido(['logo' => UploadedFile::fake()->create('virus.svg', 10, 'image/svg+xml')]))
            ->assertSessionHasErrors('logo');

        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('si el evento no se puede guardar, el logo no queda huérfano', function () {
        $this->actingAs($this->adminA);

        // Sin organización de por medio el trait lanza al guardar.
        expect(fn () => app(EventoService::class)->crear(['nombre_evento' => 'X'], UploadedFile::fake()->image('a.png')))->toThrow(Throwable::class);
        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('al volver con errores conserva lo escrito en los campos de fecha', function () {
        $this->actingAs($this->adminA)->from(route('eventos.create'))
            ->post(route('eventos.store'), eventoValido(['nombre_evento' => '']));

        $this->get(route('eventos.create'))->assertSee('value="2027-03-10T08:00"', false)->assertSee('value="2027-03-12T17:00"', false);
    });
});
