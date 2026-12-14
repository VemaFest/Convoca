<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\User;
use App\Services\QrService;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** El código QR de una inscripción (RF-M7-02) y dónde se muestra (RN-45). */
beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);
    $this->org = Organizacion::factory()->create(['slug' => 'alfa']);
    DB::table('planes')->update(['incluye_gafetes' => true]); // después: cada organización trae su plan
    DB::table('planes')->update(['max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create());
    $this->url = '/org/alfa/inscripcion/'.$this->inscripcion->codigo_qr;
    Auth::forgetGuards();
});

function ponerEstadoQr(Inscripcion $inscripcion, int $estado): void
{
    DB::table('inscripciones')->where('id_inscripcion', $inscripcion->id_inscripcion)->update(['id_estado_inscripcion' => $estado]);
}

test('el QR es una imagen PNG y cambia con el código', function () {
    $qr = app(QrService::class);
    $uno = $qr->png(str_repeat('a', 64));

    expect($uno)->toStartWith('data:image/png;base64,')
        ->and(base64_decode(substr($uno, 22)))->toStartWith("\x89PNG")
        ->and($qr->png(str_repeat('b', 64)))->not->toBe($uno);
});

test('la página de consulta muestra el QR de su código solo cuando está confirmada', function () {
    $this->get($this->url)->assertOk()->assertDontSee('data:image/png', false);

    ponerEstadoQr($this->inscripcion, EstadoInscripcion::CONFIRMADA);

    $this->get($this->url)->assertOk()->assertSee('src="'.app(QrService::class)->png($this->inscripcion->codigo_qr).'"', false);
});

test('en un evento cancelado no se muestra el QR', function () {
    ponerEstadoQr($this->inscripcion, EstadoInscripcion::CONFIRMADA);
    DB::table('eventos')->update(['id_estado_evento' => EstadoEvento::CANCELADO]);

    $this->get($this->url)->assertOk()->assertDontSee('data:image/png', false);
});
