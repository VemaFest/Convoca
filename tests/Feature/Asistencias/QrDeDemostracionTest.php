<?php

use App\Models\EstadoInscripcion;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/Escenario.php';

beforeEach(function () {
    Storage::fake('local');
    escenarioDeAsistencia($this);
    auth()->logout(); // como en la consola: sin usuario
});

it('genera los QR de la organización pedida, sin los de otra', function () {
    $this->actingAs($this->admin);
    inscritoEn($this->evento, $this->org, EstadoInscripcion::PENDIENTE, ['nombres' => 'Pia', 'apellidos' => 'Pendiente']);
    $this->actingAs($this->ajeno);
    inscritoEn(eventoConEstado($this->otra, 2, 'Ajeno'), $this->otra, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Beto', 'apellidos' => 'Ajeno']);
    auth()->logout();

    $this->artisan('convoca:qr-demo', ['--organizacion' => $this->org->slug])->assertSuccessful();

    $pagina = Storage::disk('local')->get('qr-demo.html');
    expect($pagina)->toContain('<svg')->toContain('Ana Puerta')->toContain('Pia Pendiente')->not->toContain('Beto Ajeno');
});

it('no corre fuera de local', function () {
    $this->app['env'] = 'production';

    $this->artisan('convoca:qr-demo', ['--organizacion' => $this->org->slug])->assertFailed();

    Storage::disk('local')->assertMissing('qr-demo.html');
});
