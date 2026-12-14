<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * RN-05 y RF-M3-16: la suma de los pagos no anulados no supera el monto.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    InscripcionFactory::asegurarEstado(EstadoInscripcion::CONFIRMADA);
    PagoFactory::asegurarMetodo(1);
    $org = Organizacion::factory()->create();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create();
    $crear = fn () => Inscripcion::factory()->deEvento($evento)
        ->deParticipante(Participante::factory()->deOrganizacion($org)->create())->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    $this->inscripcion = $crear();
    $this->otra = $crear();
    DB::table('inscripciones')->update(['monto' => '0.30']);
    $this->actingAs($this->organizador);
    $this->pagar = fn (string $monto, array $mas = []) => $this->post(route('inscripciones.pagos.store', $this->inscripcion), $mas + [
        'monto' => $monto, 'fecha_pago' => now()->toDateString(), 'id_metodo_pago' => 1,
    ]);
    $this->suma = fn () => DB::table('pagos')->where('id_inscripcion', $this->inscripcion->getKey())->whereNull('deleted_at')->sum('monto');
});

it('acepta abonos hasta el monto exacto, sin errores de redondeo', function () {
    // 0.1 + 0.2 con floats da 0.30000000000000004: tienen que entrar.
    ($this->pagar)('0.10')->assertSessionHas('ok');
    ($this->pagar)('0.20')->assertSessionHas('ok');

    expect((string) ($this->suma)())->toBe('0.30')
        ->and(DB::table('vista_inscripciones_saldo')->where('id_inscripcion', $this->inscripcion->getKey())->value('estado_pago'))->toBe('Pagado');
});

it('rechaza un centavo de más, dice el saldo y no deja el archivo', function () {
    ($this->pagar)('0.20');

    ($this->pagar)('0.11', ['comprobante' => UploadedFile::fake()->image('a.jpg')])
        ->assertSessionHasErrors(['monto' => 'El saldo es de L 0.10: el pago no puede superarlo.']);

    expect((string) ($this->suma)())->toBe('0.20')->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('los pagos anulados y los de otra inscripción no cuentan', function () {
    Pago::factory()->deInscripcion($this->otra)->create(['monto' => '0.30']);
    $anulado = Pago::factory()->deInscripcion($this->inscripcion)->create(['monto' => '0.30']);
    $this->actingAs($this->organizador);
    ($this->pagar)('0.01')->assertSessionHasErrors('monto');

    $anulado->delete();

    ($this->pagar)('0.30')->assertSessionHas('ok');
});

it('sin monto que cobrar no se registra nada', function () {
    DB::table('inscripciones')->update(['monto' => 0]);

    ($this->pagar)('0.01')->assertSessionHasErrors('monto');
});

it('el formulario muestra el saldo', function () {
    ($this->pagar)('0.20');

    $this->get(route('inscripciones.pagos.create', $this->inscripcion))->assertSee('Saldo pendiente: L 0.10')->assertSee('value="0.10"', false);
});
