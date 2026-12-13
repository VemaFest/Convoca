<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Models\User;
use App\Services\EventoService;
use App\Services\SedeService;
use App\Services\TipoEventoService;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_eventos' => null]);
    Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::BORRADOR)->create();
    $this->sede = Sede::factory()->deOrganizacion($org)->create();
    $this->tipo = TipoEvento::factory()->deOrganizacion($org)->create();
    $this->actingAs(User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create());
});

it('borrar: no quita una sede o un tipo que otra petición empieza a usar', function (string $cual, string $tabla, string $llave) {
    $catalogo = $this->{$cual};

    mientrasOtraPeticion(
        fn () => app(EventoService::class)->crear([
            'nombre_evento' => 'Nuevo', 'id_tipo_evento' => $this->tipo->getKey(), 'id_sede' => $this->sede->getKey(),
            'fecha_inicio' => '2027-05-01 08:00', 'fecha_fin' => '2027-05-02 08:00', 'costo' => '0',
        ]),
        fn () => $cual === 'sede'
            ? app(SedeService::class)->eliminar(Sede::findOrFail($catalogo->getKey()))
            : app(TipoEventoService::class)->eliminar(TipoEvento::findOrFail($catalogo->getKey())),
        'count(*)',
    );

    $borrado = DB::table($tabla)->where($llave, $catalogo->getKey())->value('deleted_at') !== null;
    $enUso = DB::table('eventos')->where($llave, $catalogo->getKey())->whereNull('deleted_at')->exists();
    expect($borrado && $enUso)->toBeFalse();
})->with([
    ['sede', 'sedes', 'id_sede'],
    ['tipo', 'catalogo_tipos_evento', 'id_tipo_evento'],
]);
