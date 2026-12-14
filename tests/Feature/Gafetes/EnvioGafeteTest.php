<?php

use App\Enums\Rol;
use App\Jobs\EnviarGafete;
use App\Mail\GafeteConQr;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Mail\Attachment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

/** La entrada con QR por correo: sola al confirmar y con un botón (RF-M7-09). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create(['slug' => 'alfa', 'nombre_organizacion' => 'Club Alfa', 'correo_contacto' => 'club@alfa.test']);
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['incluye_gafetes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['nombre_evento' => 'Retiro', 'cupo' => 10, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)
        ->deParticipante(Participante::factory()->deOrganizacion($this->org)->create(['correo_electronico' => 'rosa@example.test']))
        ->create(['id_estado_inscripcion' => EstadoInscripcion::PENDIENTE]));
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create();
    $this->detalle = "/inscripciones/{$this->inscripcion->id_inscripcion}";
    $this->enviar = "{$this->detalle}/enviar-gafete";
    $this->confirmar = fn () => $this->actingAs(($this->usuario)(Rol::Organizador))
        ->patch("{$this->detalle}/estado", ['estado' => EstadoInscripcion::CONFIRMADA]);
    Mail::fake();
});

test('al confirmar sale solo, con el PDF y el enlace', function () {
    ($this->confirmar)()->assertRedirect();

    Mail::assertSent(GafeteConQr::class, function (GafeteConQr $correo) {
        $correo->assertTo('rosa@example.test')->assertHasSubject('Tu entrada para Retiro')
            ->assertFrom(config('mail.from.address'), 'Club Alfa')->assertHasReplyTo('club@alfa.test')
            ->assertSeeInHtml('/org/alfa/inscripcion/'.$this->inscripcion->codigo_qr);

        return collect($correo->attachments())->sole() instanceof Attachment;
    });
    Mail::assertSentCount(1);
});

test('no sale a quien no tiene correo, ni sin plan', function (string $caso) {
    match ($caso) {
        'sin correo' => DB::table('participantes')->update(['correo_electronico' => null]),
        'sin plan' => DB::table('planes')->update(['incluye_gafetes' => false]),
    };

    ($this->confirmar)()->assertRedirect()->assertSessionMissing('error');

    Mail::assertNothingSent();
    expect((int) DB::table('inscripciones')->value('id_estado_inscripcion'))->toBe(EstadoInscripcion::CONFIRMADA);
})->with(['sin correo', 'sin plan']);

test('pasar a otro estado no envía nada', function () {
    $this->actingAs(($this->usuario)(Rol::Organizador))->patch("{$this->detalle}/estado", ['estado' => EstadoInscripcion::CANCELADA]);

    Mail::assertNothingSent();
});

test('si el evento está lleno queda en lista de espera y no sale', function () {
    DB::table('eventos')->update(['cupo' => 1]);
    Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]));

    ($this->confirmar)();

    Mail::assertNothingSent();
});

test('una falla del correo no deshace la confirmación', function () {
    Mail::shouldReceive('to')->andThrow(new TransportException('sin red'));

    ($this->confirmar)()->assertRedirect()->assertSessionMissing('error');

    expect((int) DB::table('inscripciones')->value('id_estado_inscripcion'))->toBe(EstadoInscripcion::CONFIRMADA);
});

test('el trabajo relee la inscripción: cancelada antes de enviarse, no sale', function () {
    DB::table('inscripciones')->update(['id_estado_inscripcion' => EstadoInscripcion::CANCELADA]);

    app()->call([new EnviarGafete($this->org->id_organizacion, $this->inscripcion->id_inscripcion), 'handle']);

    Mail::assertNothingSent();
});

test('el botón reenvía y avisa si el servidor de correo falla', function () {
    DB::table('inscripciones')->update(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]);
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);

    $this->actingAs($admin)->get($this->detalle)->assertSee($this->enviar);
    $this->actingAs($admin)->post($this->enviar)->assertRedirect($this->detalle)->assertSessionHas('ok');
    Mail::assertSentCount(1);

    Mail::shouldReceive('to')->andThrow(new TransportException('sin red'));
    $this->actingAs($admin)->from($this->detalle)->post($this->enviar)->assertRedirect($this->detalle)->assertSessionHas('error');
});

test('el botón no envía una pendiente, y respeta rol y organización', function () {
    $this->actingAs(($this->usuario)(Rol::Organizador))->get($this->detalle)->assertDontSee($this->enviar);
    $this->actingAs(($this->usuario)(Rol::Organizador))->from('/eventos')->post($this->enviar)->assertSessionHas('error');
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->post($this->enviar)->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->post($this->enviar)->assertNotFound();

    Mail::assertNothingSent();
});
