<?php

use App\Enums\Rol;
use App\Models\ContactoEmergencia;
use App\Models\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->org = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->ana = Inquilino::como($this->org->id_organizacion, fn () => Participante::factory()->deOrganizacion($this->org)->create());
    $this->actingAs($this->admin);
});

test('al registrar a alguien se continúa en su ficha, también desde el diálogo', function () {
    $respuesta = $this->withHeaders(['X-Dialogo' => '/participantes/create'])
        ->post(route('participantes.store'), ['nombres' => 'Nueva', 'apellidos' => 'Persona', 'id_sexo' => $this->ana->id_sexo]);

    $nueva = Inquilino::como($this->org->id_organizacion, fn () => Participante::query()->where('nombres', 'Nueva')->sole());
    $respuesta->assertNoContent()->assertHeader('X-Dialogo-Destino', route('participantes.show', $nueva));
});

test('con una inscripción activa lo dice antes de confirmar, sin botón de eliminar', function () {
    $url = route('participantes.eliminar', $this->ana);
    $this->get($url)->assertOk()->assertSee('value="DELETE"', false)->assertDontSee('No se puede eliminar todavía');

    Inquilino::como($this->org->id_organizacion, fn () => Inscripcion::factory()->deParticipante($this->ana)->enEstado(EstadoInscripcion::PENDIENTE)->create());

    $this->get($url)->assertOk()->assertSee('1 inscripción activa')->assertDontSee('value="DELETE"', false);
});

test('la ficha muestra a quién avisar, o invita a agregarlo', function () {
    $url = route('participantes.show', $this->ana);
    $this->get($url)->assertSee('No tiene contactos de emergencia')->assertSee(route('participantes.contactos.create', $this->ana), false);

    Inquilino::como($this->org->id_organizacion, fn () => ContactoEmergencia::factory()->deParticipante($this->ana)->create([
        'nombre_contacto' => 'Rosa Paz', 'telefono' => '9999-0000',
    ]));

    $this->get($url)->assertSee('Rosa Paz')->assertSee('href="tel:99990000"', false)->assertDontSee('No tiene contactos de emergencia');
});

test('la importación ofrece una plantilla con las columnas que lee', function () {
    $this->get(route('participantes.importar'))->assertSee('download="participantes.csv"', false)->assertSee('nombres%2Capellidos%2Csexo', false);
});
