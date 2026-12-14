<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\ActorDelPortal;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);

    $this->org = Organizacion::factory()->create(['slug' => 'alfa', 'correo_contacto' => 'hola@alfa.test']);
    $this->otra = Organizacion::factory()->create(['slug' => 'beta']);
    DB::table('planes')->update(['max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['cupo' => 10, 'costo' => 300, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->url = '/org/alfa/eventos/'.$this->evento->getKey().'/inscribirse';

    $this->persona = fn (array $atributos = [], ?Organizacion $org = null): Participante => Participante::factory()->deOrganizacion($org ?? $this->org)->create($atributos);
    $this->enviar = function (array $cambios = []) {
        Auth::forgetGuards();

        return $this->post($this->url, datosPublicos($cambios));
    };
    $this->personas = fn (): int => DB::table('participantes')->where('id_organizacion', $this->org->getKey())->count();
});

function datosPublicos(array $cambios = []): array
{
    return array_merge([
        'nombres' => 'Rosa', 'apellidos' => 'Mejía', 'id_sexo' => 2, 'identidad' => '0801-1990-12345',
        'correo_electronico' => 'rosa@ejemplo.test', 'telefono' => '9999-0000', 'fecha_nacimiento' => '1990-05-02',
        'nombre_contacto' => 'Luis Mejía', 'parentesco' => 'Hermano', 'telefono_contacto' => '8888-0000',
    ], $cambios);
}

test('crea participante, contacto e inscripción Pendiente con el monto copiado, firmados por el portal', function () {
    ($this->enviar)()->assertRedirect()->assertSessionHas('ok');

    $persona = DB::table('participantes')->first();
    $inscripcion = DB::table('inscripciones')->first();

    expect($persona->id_organizacion)->toBe($this->org->getKey())
        ->and($persona->nombres)->toBe('Rosa')
        ->and((int) $persona->created_by)->toBe(ActorDelPortal::ID)
        ->and((int) DB::table('contactos_emergencia')->value('created_by'))->toBe(0)
        ->and((int) $inscripcion->created_by)->toBe(0)
        ->and($inscripcion->id_estado_inscripcion)->toBe(EstadoInscripcion::PENDIENTE)
        ->and($inscripcion->monto)->toBe('300.00')
        ->and(strlen($inscripcion->codigo_qr))->toBe(64)
        ->and(ActorDelPortal::activo())->toBeFalse();
});

test('con una sesión abierta también firma el portal, no la persona conectada', function () {
    $this->actingAs(User::factory()->deOrganizacion($this->otra)->create());

    $this->post($this->url, datosPublicos())->assertSessionHas('ok');

    expect((int) DB::table('inscripciones')->value('created_by'))->toBe(0)
        ->and(DB::table('participantes')->value('id_organizacion'))->toBe($this->org->getKey());
});

test('fuera del portal, escribir sin usuario sigue prohibido', function () {
    Auth::forgetGuards();

    expect(fn () => Inquilino::como($this->org, fn () => Participante::create(['nombres' => 'A', 'apellidos' => 'B', 'id_sexo' => 1])))
        ->toThrow(LogicException::class, 'actor autenticado');
});

test('con el cupo lleno de confirmadas nace en Lista de espera', function () {
    Inquilino::como($this->org, function () {
        $this->evento->update(['cupo' => 1]);
        Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]);
    });

    ($this->enviar)()->assertSessionHas('ok', 'Tu inscripción quedó registrada como Lista de espera. Guardá tu enlace antes de cerrar esta página.');
});

test('reutiliza por identidad, aunque venga con otro formato, y completa solo lo que falta', function () {
    $rosa = ($this->persona)(['nombres' => 'Rosa María', 'identidad' => '0801199012345', 'correo_electronico' => null, 'telefono' => '2222-2222', 'fecha_nacimiento' => null]);

    ($this->enviar)(['nombres' => 'Impostora', 'telefono' => '0000-0000'])->assertSessionHas('ok');

    $fila = DB::table('participantes')->where('id_participante', $rosa->getKey())->first();

    expect(($this->personas)())->toBe(1)
        ->and($fila->nombres)->toBe('Rosa María')
        ->and($fila->telefono)->toBe('2222-2222')
        ->and($fila->identidad)->toBe('0801199012345')
        ->and($fila->correo_electronico)->toBe('rosa@ejemplo.test')
        ->and($fila->fecha_nacimiento)->toBe('1990-05-02')
        ->and((int) $fila->updated_by)->toBe(0);
});

test('reutiliza por correo cuando no hay identidades que se contradigan', function () {
    $rosa = ($this->persona)(['identidad' => null, 'correo_electronico' => 'ROSA@ejemplo.test']);

    ($this->enviar)()->assertSessionHas('ok');

    expect(($this->personas)())->toBe(1)
        ->and(DB::table('inscripciones')->value('id_participante'))->toBe($rosa->getKey())
        ->and(DB::table('participantes')->value('identidad'))->toBe('0801-1990-12345');
});

test('si el correo es de alguien con otra identidad, no inscribe a nadie', function () {
    ($this->persona)(['identidad' => '0101197000001', 'correo_electronico' => 'rosa@ejemplo.test']);

    ($this->enviar)()->assertRedirect($this->url)->assertSessionHas('aviso');

    expect(($this->personas)())->toBe(1)->and(DB::table('inscripciones')->count())->toBe(0);
});

test('la identidad manda sobre el correo, y el correo de otra persona no se copia', function () {
    $rosa = ($this->persona)(['identidad' => '0801199012345', 'correo_electronico' => null]);
    ($this->persona)(['identidad' => '0101197000001', 'correo_electronico' => 'rosa@ejemplo.test']);

    ($this->enviar)()->assertSessionHas('ok');

    expect(DB::table('inscripciones')->value('id_participante'))->toBe($rosa->getKey())
        ->and(DB::table('participantes')->where('id_participante', $rosa->getKey())->value('correo_electronico'))->toBeNull();
});

test('el contacto de emergencia que ya existe no se toca ni se duplica', function () {
    $rosa = ($this->persona)(['identidad' => '0801199012345']);
    Inquilino::como($this->org, fn () => $rosa->contactos()->create(['nombre_contacto' => 'El de siempre', 'telefono' => '1']));

    ($this->enviar)()->assertSessionHas('ok');

    expect(DB::table('contactos_emergencia')->pluck('nombre_contacto')->all())->toBe(['El de siempre']);
});

test('la misma persona en otra organización es otra: no se toca la de allá', function () {
    $alla = ($this->persona)(['identidad' => '0801199012345', 'telefono' => null], $this->otra);

    ($this->enviar)()->assertSessionHas('ok');

    expect(($this->personas)())->toBe(1)
        ->and(DB::table('inscripciones')->value('id_participante'))->not->toBe($alla->getKey())
        ->and(DB::table('participantes')->where('id_participante', $alla->getKey())->value('telefono'))->toBeNull();
});

test('un segundo envío no crea otra inscripción, y el mensaje no nombra a nadie', function (string $como) {
    $rosa = ($this->persona)(['nombres' => 'Nombreguardado', 'identidad' => '0801199012345']);
    $inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->deParticipante($rosa)->create());

    Inquilino::como($this->org, fn () => match ($como) {
        'activa' => null,
        'cancelada' => $inscripcion->forceFill(['id_estado_inscripcion' => EstadoInscripcion::CANCELADA])->save(),
        'en la papelera' => $inscripcion->delete(),
    });

    ($this->enviar)()->assertRedirect($this->url);

    expect(session('aviso'))->toContain('Ya hay una inscripción')->toContain('hola@alfa.test')->not->toContain('Nombreguardado')
        ->and(DB::table('inscripciones')->count())->toBe(1);
})->with(['activa', 'cancelada', 'en la papelera']);

test('a alguien que está en la papelera no se le revive ni se cuenta que está ahí', function () {
    $rosa = ($this->persona)(['identidad' => '0801199012345']);
    Inquilino::como($this->org, fn () => $rosa->delete());

    ($this->enviar)()->assertRedirect($this->url);

    expect(session('aviso'))->toStartWith('No pudimos completar')->not->toContain('papelera')
        ->and(($this->personas)())->toBe(1)->and(DB::table('inscripciones')->count())->toBe(0);
});

test('sin lugar en el plan no se crea a nadie, y el mensaje no habla del plan', function () {
    ($this->persona)();
    DB::table('planes')->update(['max_participantes' => 1]);

    ($this->enviar)()->assertRedirect($this->url);

    expect(session('aviso'))->toStartWith('No pudimos completar')->not->toContain('plan')
        ->and(($this->personas)())->toBe(1);
});

test('no se inscribe en un evento que no está Abierto, y no queda ningún participante suelto', function (int $estado) {
    Inquilino::como($this->org, fn () => $this->evento->forceFill(['id_estado_evento' => $estado])->save());

    ($this->enviar)();

    expect(($this->personas)())->toBe(0)->and(DB::table('inscripciones')->count())->toBe(0);
})->with([EstadoEvento::BORRADOR, EstadoEvento::CERRADO, EstadoEvento::FINALIZADO, EstadoEvento::CANCELADO]);

test('el evento de otra organización no se alcanza por este slug', function () {
    Auth::forgetGuards();

    $this->post(str_replace('alfa', 'beta', $this->url), datosPublicos())->assertNotFound();

    expect(DB::table('inscripciones')->count())->toBe(0)->and(DB::table('participantes')->count())->toBe(0);
});

test('lo que no está en el formulario no entra', function () {
    ($this->enviar)([
        'id_organizacion' => $this->otra->getKey(), 'id_evento' => 999, 'monto' => 0, 'id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA,
        'codigo_qr' => 'elegido-por-mi', 'created_by' => 1,
    ])->assertSessionHas('ok');

    $inscripcion = DB::table('inscripciones')->first();

    expect($inscripcion->monto)->toBe('300.00')
        ->and($inscripcion->id_estado_inscripcion)->toBe(EstadoInscripcion::PENDIENTE)
        ->and($inscripcion->codigo_qr)->not->toBe('elegido-por-mi')
        ->and((int) $inscripcion->created_by)->toBe(0)
        ->and(DB::table('participantes')->value('id_organizacion'))->toBe($this->org->getKey());
});

test('valida los campos y vuelve al formulario', function (array $cambios, string $campo) {
    ($this->enviar)($cambios)->assertRedirect($this->url)->assertSessionHasErrors($campo);

    expect(($this->personas)())->toBe(0);
})->with([
    'sin nombres' => [['nombres' => ''], 'nombres'],
    'sin apellidos' => [['apellidos' => ''], 'apellidos'],
    'sexo inexistente' => [['id_sexo' => 99], 'id_sexo'],
    'sin correo, aunque traiga identidad' => [['correo_electronico' => ''], 'correo_electronico'],
    'correo mal escrito' => [['correo_electronico' => 'rosa'], 'correo_electronico'],
    'sin teléfono' => [['telefono' => ''], 'telefono'],
    'nacimiento futuro' => [['fecha_nacimiento' => '2999-01-01'], 'fecha_nacimiento'],
    'contacto sin nombre' => [['nombre_contacto' => ''], 'nombre_contacto'],
    'contacto sin teléfono' => [['telefono_contacto' => ''], 'telefono_contacto'],
]);

test('la identidad es opcional', function () {
    ($this->enviar)(['identidad' => ''])->assertSessionHas('ok');
});

test('sin contacto de emergencia se inscribe y no se crea ninguno', function () {
    ($this->enviar)(['nombre_contacto' => '', 'parentesco' => '', 'telefono_contacto' => ''])->assertSessionHas('ok');

    expect(DB::table('inscripciones')->count())->toBe(1)
        ->and(DB::table('contactos_emergencia')->count())->toBe(0);
});
