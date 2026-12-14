<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\GafetePdfService;
use App\Services\QrService;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** El gafete en PDF de una inscripción (RF-M7-01, 02, 06 y 08). */
beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);
    $this->super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($this->super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create(['slug' => 'alfa', 'nombre_organizacion' => 'Club Alfa']);
    $this->otra = Organizacion::factory()->create(['slug' => 'beta']);
    DB::table('planes')->update(['incluye_gafetes' => true]); // después: cada organización trae su plan
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['nombre_evento' => 'Retiro', 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()
        ->deEvento($this->evento)
        ->deParticipante(Participante::factory()->deOrganizacion($this->org)->create(['nombres' => 'Rosa', 'apellidos' => 'Mejía']))
        ->create());
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create();
    $this->url = "/inscripciones/{$this->inscripcion->id_inscripcion}/gafete";
    $this->publico = '/org/alfa/inscripcion/'.$this->inscripcion->codigo_qr.'/gafete';
});

function ponerEstadoGafete(int $estado): void
{
    DB::table('inscripciones')->update(['id_estado_inscripcion' => $estado]);
}

function esUnPdfDeGafete($respuesta): void
{
    $respuesta->assertOk()->assertHeader('content-type', 'application/pdf');
    expect($respuesta->getContent())->toStartWith('%PDF');
}

test('el Administrador y el Organizador lo descargan; Registro de entrada no', function () {
    esUnPdfDeGafete($this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->get($this->url));
    esUnPdfDeGafete($this->actingAs(($this->usuario)(Rol::Organizador))->get($this->url.'?formato=media_carta'));
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($this->url)->assertForbidden();
});

test('otra organización no lo encuentra', function () {
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->get($this->url)->assertNotFound();
});

test('lleva el nombre, el evento, la organización y el QR del token, y el token no va como texto', function () {
    $datos = Inquilino::como($this->org, fn () => app(GafetePdfService::class)->datos(collect([$this->inscripcion->fresh()])))->first();

    expect($datos)->toMatchArray(['nombre' => 'Rosa Mejía', 'evento' => 'Retiro', 'organizacion' => 'Club Alfa', 'logoOrganizacion' => null])
        ->and($datos['qr'])->toBe(app(QrService::class)->png($this->inscripcion->codigo_qr));

    expect(view('gafetes.pdf', ['hojas' => collect([collect([$datos])]), 'formato' => 'credencial'])->render())
        ->toContain('Rosa Mejía')->toContain('Retiro')->not->toContain($this->inscripcion->codigo_qr);
});

test('los logos de la organización y del evento van incrustados', function () {
    Storage::disk('public')->put('logos/o.png', 'x');
    Storage::disk('public')->put('logos/e.png', 'y');
    DB::table('organizaciones')->update(['logo_path' => 'logos/o.png']);
    DB::table('eventos')->update(['logo_path' => 'logos/e.png']);

    $datos = Inquilino::como($this->org, fn () => app(GafetePdfService::class)->datos(collect([$this->inscripcion->fresh()])))->first();

    expect($datos['logoOrganizacion'])->toEndWith(';base64,'.base64_encode('x'))
        ->and($datos['logoEvento'])->toEndWith(';base64,'.base64_encode('y'));
});

test('cada formato tiene su tamaño de hoja', function (string $formato, float $ancho, float $alto) {
    $pdf = $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->get($this->url."?formato={$formato}")->getContent();

    expect($pdf)->toContain(sprintf('/MediaBox [0.000 0.000 %.3f %.3f]', $ancho, $alto))
        ->and(preg_match_all('#/Type /Page\b#', $pdf))->toBe(1);
})->with([['credencial', 283.46, 396.85], ['media_carta', 396.0, 612.0]]);

test('un formato desconocido no genera nada', function () {
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->from('/eventos')->get($this->url.'?formato=carta')
        ->assertRedirect('/eventos')->assertSessionHasErrors('formato');
});

test('no hay gafete si está cancelada o en lista de espera, ni si el evento se canceló', function (string $caso) {
    match ($caso) {
        'cancelada' => ponerEstadoGafete(EstadoInscripcion::CANCELADA),
        'espera' => ponerEstadoGafete(EstadoInscripcion::LISTA_ESPERA),
        'evento' => DB::table('eventos')->update(['id_estado_evento' => EstadoEvento::CANCELADO]),
    };

    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->from('/eventos')->get($this->url)
        ->assertRedirect('/eventos')->assertSessionHas('error');
})->with(['cancelada', 'espera', 'evento']);

test('por el enlace público solo se descarga estando confirmada', function () {
    auth()->forgetGuards();
    $this->get($this->publico)->assertNotFound();
    $this->get('/org/alfa/inscripcion/'.$this->inscripcion->codigo_qr)->assertDontSee('Descargar mi gafete');

    ponerEstadoGafete(EstadoInscripcion::CONFIRMADA);

    $respuesta = $this->get($this->publico);
    esUnPdfDeGafete($respuesta);
    $respuesta->assertHeader('cache-control', 'no-store, private');
    $this->get('/org/alfa/inscripcion/'.$this->inscripcion->codigo_qr)->assertSee('Descargar mi gafete');
    $this->get(str_replace('/org/alfa/', '/org/beta/', $this->publico))->assertNotFound();

    DB::table('eventos')->update(['id_estado_evento' => EstadoEvento::CANCELADO]);
    $this->get($this->publico)->assertNotFound();
});

test('el detalle de la inscripción ofrece el gafete a quien puede y cuando lo hay', function () {
    $detalle = "/inscripciones/{$this->inscripcion->id_inscripcion}";

    $this->actingAs(($this->usuario)(Rol::Organizador))->get($detalle)->assertSee($this->url);
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($detalle)->assertDontSee($this->url);

    ponerEstadoGafete(EstadoInscripcion::CANCELADA);
    $this->actingAs(($this->usuario)(Rol::Organizador))->get($detalle)->assertDontSee($this->url);
});
