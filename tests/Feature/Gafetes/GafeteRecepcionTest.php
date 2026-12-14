<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Queries\GafeteQuery;
use App\Services\GafetePdfService;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/** El gafete que se entrega en recepción: sin QR, nueve por hoja y con el comité (RF-M7-10). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create(['nombre_organizacion' => 'Club Alfa']);
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['incluye_gafetes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['nombre_evento' => 'Retiro', 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->persona = fn (string $apellidos, string $nombres = 'Ana') => Participante::factory()->deOrganizacion($this->org)->create(['apellidos' => $apellidos, 'nombres' => $nombres]);
    $this->inscribir = fn (Participante $persona, int $estado = EstadoInscripcion::CONFIRMADA) => Inquilino::como($this->org, fn () => Inscripcion::factory()
        ->deEvento($this->evento)->deParticipante($persona)->create(['id_estado_inscripcion' => $estado]));
    $this->alComite = fn (Participante $persona, string $comite, ?Evento $evento = null) => Inquilino::como($this->org, function () use ($persona, $comite, $evento) {
        $elComite = ComiteEvento::query()->where('nombre_comite', $comite)->where('id_evento', ($evento ?? $this->evento)->id_evento)->first()
            ?? ComiteEvento::factory()->deEvento($evento ?? $this->evento)->create(['nombre_comite' => $comite]);

        return ComiteMiembro::factory()->deComite($elComite)->deParticipante($persona)->create();
    });
    $this->personas = fn (string $filtro = 'confirmadas') => Inquilino::como($this->org, fn () => app(GafeteQuery::class)->personas($this->evento, $filtro)->pluck('apellidos')->all());
    $this->datos = fn () => Inquilino::como($this->org, fn () => app(GafetePdfService::class)
        ->datosRecepcion($this->evento, app(GafeteQuery::class)->personas($this->evento, 'confirmadas')->get()));
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create();
    $this->lote = "/eventos/{$this->evento->id_evento}/gafetes/recepcion";
});

test('van los inscritos del filtro y los de comité aunque no estén inscritos, una vez cada uno', function () {
    $ambos = ($this->persona)('Zelaya');
    ($this->inscribir)($ambos);
    ($this->alComite)($ambos, 'Cocina');
    ($this->alComite)(($this->persona)('Andino'), 'Cocina');
    ($this->inscribir)(($this->persona)('Pendiente'), EstadoInscripcion::PENDIENTE);
    ($this->inscribir)(($this->persona)('Cancelado'), EstadoInscripcion::CANCELADA);
    $otro = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    ($this->alComite)(($this->persona)('Ajeno'), 'Sonido', $otro);
    $fuera = ($this->alComite)(($this->persona)('Retirado'), 'Cocina');
    DB::table('comite_miembros')->where('id_miembro', $fuera->id_miembro)->update(['deleted_at' => now()]);

    expect(($this->personas)())->toBe(['Andino', 'Zelaya'])
        ->and(($this->personas)('todas'))->toBe(['Andino', 'Pendiente', 'Zelaya']);
});

test('lleva el nombre y cada comité con su rol, y nada sensible ni QR', function () {
    $persona = ($this->persona)('Mejía', 'Rosa');
    $inscripcion = ($this->inscribir)($persona);
    ($this->alComite)($persona, 'Logística');
    ($this->alComite)($persona, 'Cocina');
    $rol = DB::table('catalogo_roles_comite')->where('id_rol_comite', DB::table('comite_miembros')->value('id_rol_comite'))->value('nombre_rol_comite');

    $gafete = ($this->datos)()->sole();

    expect($gafete)->toMatchArray(['nombre' => 'Rosa Mejía', 'evento' => 'Retiro', 'organizacion' => 'Club Alfa'])
        ->and($gafete['comites'])->toBe(["Cocina · {$rol}", "Logística · {$rol}"])
        ->and($gafete)->not->toHaveKey('qr');

    $html = view('gafetes.recepcion', ['hojas' => collect([collect([$gafete])])])->render();
    expect($html)->toContain('Rosa Mejía')->toContain('Cocina')
        ->not->toContain('data:image/png')->not->toContain($inscripcion->codigo_qr)->not->toContain((string) $persona->identidad ?: 'sin-identidad');
});

test('caben nueve por hoja carta vertical', function () {
    foreach (range(1, 10) as $i) {
        ($this->inscribir)(($this->persona)("Persona {$i}"));
    }

    $pdf = $this->actingAs(($this->usuario)(Rol::Organizador))->get($this->lote)->assertOk()->assertHeader('content-type', 'application/pdf')->getContent();

    expect(preg_match_all('#/Type /Page\b#', $pdf))->toBe(2)
        ->and($pdf)->toContain('/MediaBox [0.000 0.000 612.000 792.000]');
});

test('el de una sola persona es una hoja', function () {
    $inscripcion = ($this->inscribir)(($this->persona)('Zelaya'));

    $pdf = $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))
        ->get("/inscripciones/{$inscripcion->id_inscripcion}/gafete-recepcion")->assertOk()->getContent();

    expect(preg_match_all('#/Type /Page\b#', $pdf))->toBe(1);
});

test('mismos permisos, plan y aislamiento que los demás gafetes', function () {
    $inscripcion = ($this->inscribir)(($this->persona)('Zelaya'));
    $uno = "/inscripciones/{$inscripcion->id_inscripcion}/gafete-recepcion";

    foreach ([$uno, $this->lote] as $ruta) {
        $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($ruta)->assertForbidden();
        $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->get($ruta)->assertNotFound();
    }
    DB::table('planes')->update(['incluye_gafetes' => false]);
    foreach ([$uno, $this->lote] as $ruta) {
        $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->get($ruta)->assertForbidden();
    }
});

test('en un evento cancelado no se imprimen', function () {
    ($this->inscribir)(($this->persona)('Zelaya'));
    DB::table('eventos')->update(['id_estado_evento' => EstadoEvento::CANCELADO]);

    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->from('/eventos')->get($this->lote)->assertRedirect('/eventos')->assertSessionHas('error');
});
