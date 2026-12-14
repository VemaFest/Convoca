<?php

use App\Models\ActividadEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);

    $this->org = Organizacion::factory()->create(['slug' => 'alfa']);
    $this->otra = Organizacion::factory()->create(['slug' => 'beta']);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create([
        'nombre_evento' => 'Retiro anual', 'descripcion' => 'Tres días en la montaña', 'cupo' => 3, 'costo' => 250,
        'id_estado_evento' => EstadoEvento::ABIERTO,
    ]);
    $this->url = '/org/alfa/eventos/'.$this->evento->getKey();
});

test('un visitante ve el detalle: descripción, costo y cupos, sin la agenda (la agenda ordenada queda en la API)', function () {
    Inquilino::como($this->org, function () {
        foreach ([['Cena', 2], ['Apertura', 1]] as [$titulo, $hora]) {
            ActividadEvento::factory()->deEvento($this->evento)->create([
                'titulo' => $titulo, 'fecha_hora_inicio' => $this->evento->fecha_inicio->copy()->addHours($hora),
                'fecha_hora_fin' => $this->evento->fecha_inicio->copy()->addHours($hora + 1),
            ]);
        }
        Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]);
        Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::PENDIENTE]);
    });
    Auth::forgetGuards();

    $this->get($this->url)->assertOk()
        ->assertSee('Tres días en la montaña')->assertSee('L 250.00')
        ->assertSee('Quedan 2 lugares')
        ->assertDontSee('Apertura')->assertDontSee('Cena');

    $this->getJson('/api/publico/alfa/eventos/'.$this->evento->getKey())
        ->assertJsonPath('agenda.0.titulo', 'Apertura')->assertJsonPath('agenda.1.titulo', 'Cena');
});

test('con el cupo lleno de confirmadas avisa de la lista de espera', function () {
    Inquilino::como($this->org, fn () => Inscripcion::factory()->count(3)->deEvento($this->evento)
        ->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]));
    Auth::forgetGuards();

    $this->get($this->url)->assertSee('Cupo lleno');
});

test('ningún dato de las personas inscritas sale en la página', function () {
    $inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create());
    $participante = Inquilino::como($this->org, fn () => $inscripcion->participante);
    Auth::forgetGuards();

    $this->get($this->url)->assertOk()
        ->assertDontSee($participante->apellidos)
        ->assertDontSee($inscripcion->codigo_qr);
});

test('un evento que no está Abierto, o está borrado, no tiene página', function () {
    foreach ([EstadoEvento::BORRADOR, EstadoEvento::CERRADO, EstadoEvento::FINALIZADO, EstadoEvento::CANCELADO] as $estado) {
        Inquilino::como($this->org, fn () => $this->evento->forceFill(['id_estado_evento' => $estado])->save());
        $this->get($this->url)->assertNotFound();
    }

    Inquilino::como($this->org, function () {
        $this->evento->forceFill(['id_estado_evento' => EstadoEvento::ABIERTO])->save();
        $this->evento->delete();
    });
    $this->get($this->url)->assertNotFound();
});

test('el evento de otra organización no se alcanza por este slug', function () {
    Auth::forgetGuards();

    $this->get('/org/beta/eventos/'.$this->evento->getKey())->assertNotFound();
});

test('con coordenadas se incrusta el mapa de OpenStreetMap; sin ellas, no', function () {
    $sede = Sede::factory()->deOrganizacion($this->org)->create(['nombre_sede' => 'Finca', 'latitud' => 14.0723, 'longitud' => -87.1921]);
    Inquilino::como($this->org, fn () => $this->evento->update(['id_sede' => $sede->getKey()]));
    Auth::forgetGuards();

    $this->get($this->url)->assertSee('title="Mapa de Finca"', false)
        ->assertSee('export/embed.html?bbox=-87.197100%2C14.069300%2C-87.187100%2C14.075300&amp;layer=mapnik&amp;marker=14.072300%2C-87.192100', false);

    Inquilino::como($this->org, fn () => Sede::query()->toBase()->where('id_sede', $sede->getKey())->update(['latitud' => null, 'longitud' => null]));

    $this->get($this->url)->assertSee('Finca')->assertDontSee('<iframe', false);
});
