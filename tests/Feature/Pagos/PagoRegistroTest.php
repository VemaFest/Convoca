<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * RF-M3-14, RF-M3-18, RN-46, RNF-10 y RNF-12.
 */
beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    config(['filesystems.default' => 'public']); // como en .env.example: el comprobante no puede seguirlo

    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    foreach ([1, 2] as $metodo) {
        PagoFactory::asegurarMetodo($metodo);
    }
    $org = Organizacion::factory()->create();
    $otra = Organizacion::factory()->create();
    $this->org = $org;
    $this->admin = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->registro = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->ajeno = User::factory()->deOrganizacion($otra)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create(['costo' => 500]);
    $this->inscripcion = Inscripcion::factory()->deEvento($this->evento)
        ->deParticipante(Participante::factory()->deOrganizacion($org)->create())->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    DB::table('inscripciones')->update(['monto' => 500]);
    $this->actingAs($this->organizador);
    $this->pagar = fn (array $datos = []) => $this->post(route('inscripciones.pagos.store', $this->inscripcion), $datos + [
        'monto' => '200.00', 'fecha_pago' => now()->toDateString(), 'id_metodo_pago' => 2,
    ]);
    $this->pagos = fn () => DB::table('pagos')->count();
});

it('registra el pago con su comprobante en el disco privado, con nombre generado', function () {
    ($this->pagar)(['referencia' => 'TRF-9', 'comprobante' => UploadedFile::fake()->image('cuenta-de-ana.jpg'), 'comprobante_path' => 'x/y.php', 'id_inscripcion' => 999])
        ->assertSessionHas('ok', 'Pago de L 200.00 registrado.');

    $pago = DB::table('pagos')->first();
    expect($pago->monto)->toBe('200.00')
        ->and($pago->id_inscripcion)->toBe($this->inscripcion->getKey())
        ->and($pago->referencia)->toBe('TRF-9')
        ->and($pago->created_by)->toBe($this->organizador->id)
        ->and($pago->comprobante_path)->toStartWith('comprobantes/')->not->toContain('cuenta-de-ana');
    Storage::disk('local')->assertExists($pago->comprobante_path);
    expect(Storage::disk('public')->allFiles())->toBe([]);
    $this->get('/storage/'.$pago->comprobante_path)->assertNotFound();
});

it('el comprobante es opcional', function () {
    ($this->pagar)()->assertSessionHas('ok');

    expect(DB::table('pagos')->value('comprobante_path'))->toBeNull();
    $this->get(route('pagos.comprobante', DB::table('pagos')->value('id_pago')))->assertNotFound();
});

it('sirve el comprobante a quien puede ver pagos, para verlo o bajarlo', function () {
    ($this->pagar)(['comprobante' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf')]);
    $pago = DB::table('pagos')->value('id_pago');

    foreach ([$this->organizador, $this->admin] as $usuario) {
        $respuesta = $this->actingAs($usuario)->get(route('pagos.comprobante', $pago))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        expect($respuesta->headers->get('Content-Disposition'))->toStartWith('inline')->toContain("comprobante-{$pago}.pdf");
    }
    expect($this->get(route('pagos.comprobante', [$pago, 'descargar' => 1]))->headers->get('Content-Disposition'))->toStartWith('attachment');
});

it('el comprobante de otra organización es 404, Registro de entrada no lo ve y sin sesión se va al login', function () {
    ($this->pagar)(['comprobante' => UploadedFile::fake()->image('a.png')]);
    $url = route('pagos.comprobante', DB::table('pagos')->value('id_pago'));

    $this->actingAs($this->ajeno)->get($url)->assertNotFound();
    $this->actingAs($this->registro)->get($url)->assertForbidden();
    app('auth')->forgetGuards();
    $this->get($url)->assertRedirect(route('login'));
});

it('valida', function (array $datos, string $campo) {
    ($this->pagar)($datos)->assertSessionHasErrors($campo);

    expect(($this->pagos)())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'cero' => [['monto' => '0'], 'monto'],
    'negativo' => [['monto' => '-5'], 'monto'],
    'tres decimales' => [['monto' => '10.005'], 'monto'],
    'notación científica' => [['monto' => '1e2'], 'monto'],
    'fecha futura' => [['fecha_pago' => '2099-01-01'], 'fecha_pago'],
    'método inexistente' => [['id_metodo_pago' => 99], 'id_metodo_pago'],
    'referencia larga' => [['referencia' => str_repeat('a', 81)], 'referencia'],
    'un ejecutable' => fn () => [['comprobante' => UploadedFile::fake()->create('x.exe', 1, 'application/x-msdownload')], 'comprobante'],
    'más de 4 MB' => fn () => [['comprobante' => UploadedFile::fake()->create('r.pdf', 4097, 'application/pdf')], 'comprobante'],
]);

it('un archivo que PHP descartó por grande lo dice, y no registra el pago sin él', function () {
    $recortado = new UploadedFile(__FILE__, 'foto.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

    ($this->pagar)(['comprobante' => $recortado])
        ->assertSessionHasErrors(['comprobante' => 'El comprobante es muy grande: este servidor admite hasta '.ini_get('upload_max_filesize').'.']);
    expect(($this->pagos)())->toBe(0);
});

it('un envío mayor que post_max_size responde con su propia página', function () {
    $this->call('POST', route('inscripciones.pagos.store', $this->inscripcion), server: ['CONTENT_LENGTH' => 10 * 1024 ** 3])
        ->assertStatus(413)->assertSee('El archivo es muy grande');
});

it('solo si el evento no está Cancelado y la inscripción está Pendiente o Confirmada', function (int $estadoEvento, int $estado, bool $cobra) {
    Evento::factory()->deOrganizacion($this->org)->enEstado($estadoEvento)->create(); // siembra el estado
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => $estadoEvento]);
    DB::table('inscripciones')->update(['id_estado_inscripcion' => $estado]);
    $this->actingAs($this->organizador);

    $respuesta = ($this->pagar)(['comprobante' => UploadedFile::fake()->image('a.jpg')]);

    $respuesta->assertSessionHas($cobra ? 'ok' : 'error');
    expect(($this->pagos)())->toBe($cobra ? 1 : 0)->and(count(Storage::disk('local')->allFiles()))->toBe($cobra ? 1 : 0);
    $boton = route('inscripciones.pagos.create', $this->inscripcion);
    $pantalla = $this->get(route('inscripciones.pagos.index', $this->inscripcion));
    $cobra ? $pantalla->assertSee($boton, false) : $pantalla->assertDontSee($boton, false);
    $this->get($boton)->assertStatus($cobra ? 200 : 302);
})->with([
    'abierto, pendiente' => [EstadoEvento::ABIERTO, EstadoInscripcion::PENDIENTE, true],
    'abierto, confirmada' => [EstadoEvento::ABIERTO, EstadoInscripcion::CONFIRMADA, true],
    'abierto, lista de espera' => [EstadoEvento::ABIERTO, EstadoInscripcion::LISTA_ESPERA, false],
    'abierto, cancelada' => [EstadoEvento::ABIERTO, EstadoInscripcion::CANCELADA, false],
    'finalizado, confirmada' => [EstadoEvento::FINALIZADO, EstadoInscripcion::CONFIRMADA, true],
    'finalizado, lista de espera' => [EstadoEvento::FINALIZADO, EstadoInscripcion::LISTA_ESPERA, false],
    'cancelado, confirmada' => [EstadoEvento::CANCELADO, EstadoInscripcion::CONFIRMADA, false],
]);

it('Registro de entrada no registra pagos', function () {
    $this->actingAs($this->registro);

    $this->get(route('inscripciones.pagos.create', $this->inscripcion))->assertForbidden();
    ($this->pagar)()->assertForbidden();
    $this->get(route('inscripciones.show', $this->inscripcion))->assertDontSee(route('inscripciones.pagos.index', $this->inscripcion), false);
    $this->get(route('inscripciones.pagos.index', $this->inscripcion))->assertForbidden();
    expect(($this->pagos)())->toBe(0);
});

it('no registra en la inscripción de otra organización', function () {
    $this->actingAs($this->ajeno);

    ($this->pagar)()->assertNotFound();
    $this->get(route('inscripciones.pagos.create', $this->inscripcion))->assertNotFound();
    expect(($this->pagos)())->toBe(0);
});
