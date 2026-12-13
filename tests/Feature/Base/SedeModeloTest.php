<?php

use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->actor = User::factory()->superadministrador()->create();
    $this->actingAs($this->actor);
});

/**
 * Inserta saltándose el modelo y la validación: así se prueba lo que la base hace cumplir sola.
 */
function insertarSedeCruda(?string $latitud, ?string $longitud): bool
{
    return DB::table('sedes')->insert([
        'id_organizacion' => Organizacion::factory()->create()->id_organizacion,
        'nombre_sede' => 'Cruda', 'latitud' => $latitud, 'longitud' => $longitud, 'created_by' => 1,
    ]);
}

test('la tabla existe con las columnas del esquema', function () {
    expect(Schema::hasColumns('sedes', [
        'id_sede', 'id_organizacion', 'nombre_sede', 'direccion', 'latitud', 'longitud',
        'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue();
});

test('una sede nueva guarda su organización, sus coordenadas y al actor como creador', function () {
    $organizacion = Organizacion::factory()->create();

    $sede = Sede::factory()->deOrganizacion($organizacion)->conCoordenadas()->create();
    $guardada = Inquilino::como($organizacion, fn () => $sede->fresh());

    expect($guardada->id_organizacion)->toBe($organizacion->id_organizacion)
        ->and($guardada->latitud)->toBe('14.081700')
        ->and($guardada->longitud)->toBe('-87.206800')
        ->and($guardada->created_by)->toBe($this->actor->id)
        ->and($guardada->updated_by)->toBeNull();
});

describe('el CHECK de coordenadas (RN-17)', function () {
    test('acepta las dos o ninguna, también en los bordes del rango', function (?string $latitud, ?string $longitud) {
        expect(insertarSedeCruda($latitud, $longitud))->toBeTrue();
    })->with([
        'ninguna' => [null, null],
        'las dos' => ['14.0817', '-87.2068'],
        'borde inferior' => ['-90', '-180'],
        'borde superior' => ['90', '180'],
    ]);

    test('rechaza media coordenada y los valores fuera de rango', function (?string $latitud, ?string $longitud) {
        expect(fn () => insertarSedeCruda($latitud, $longitud))->toThrow(QueryException::class, 'chk_sede_coordenadas');
    })->with([
        'solo latitud' => ['14.0817', null],
        'solo longitud' => [null, '-87.2068'],
        'latitud alta' => ['90.000001', '0'],
        'latitud baja' => ['-90.000001', '0'],
        'longitud alta' => ['0', '180.000001'],
        'longitud baja' => ['0', '-180.000001'],
    ]);
});

test('el nombre es único dentro de una organización, también contra la papelera', function () {
    $organizacion = Organizacion::factory()->create();
    Sede::factory()->deOrganizacion($organizacion)->create(['nombre_sede' => 'Salón central']);
    $borrada = Sede::factory()->deOrganizacion($organizacion)->create(['nombre_sede' => 'Anexo']);
    Inquilino::como($organizacion, fn () => $borrada->delete());

    foreach (['Salón central', 'Anexo'] as $nombre) {
        expect(fn () => Sede::factory()->deOrganizacion($organizacion)->create(['nombre_sede' => $nombre]))
            ->toThrow(QueryException::class, 'uq_sede_nombre');
    }
});

test('el mismo nombre se puede usar en otra organización', function () {
    Sede::factory()->create(['nombre_sede' => 'Salón central']);
    Sede::factory()->create(['nombre_sede' => 'Salón central']);

    expect(Inquilino::entreOrganizaciones(fn () => Sede::where('nombre_sede', 'Salón central')->count()))->toBe(2);
});

test('la organización, el actor y la auditoría no se asignan en masa', function () {
    $sede = new Sede(['nombre_sede' => 'Salón', 'id_organizacion' => 5, 'created_by' => 999, 'deleted_by' => 999]);

    expect($sede->id_organizacion)->toBeNull()->and($sede->created_by)->toBeNull()->and($sede->deleted_by)->toBeNull();
});

test('actualizar con id_organizacion no mueve la sede a otra organización', function () {
    $propia = Organizacion::factory()->create();
    $ajena = Organizacion::factory()->create();
    $sede = Sede::factory()->deOrganizacion($propia)->create();

    Inquilino::como($propia, fn () => $sede->update(['nombre_sede' => 'Renombrada', 'id_organizacion' => $ajena->id_organizacion]));

    $fila = DB::table('sedes')->where('id_sede', $sede->getKey())->first();
    expect($fila->id_organizacion)->toBe($propia->id_organizacion)->and($fila->nombre_sede)->toBe('Renombrada');
});

test('borrar es suave y queda atribuido al actor', function () {
    $organizacion = Organizacion::factory()->create();
    $sede = Sede::factory()->deOrganizacion($organizacion)->create();

    Inquilino::como($organizacion, function () use ($sede) {
        $sede->delete();

        expect(Sede::count())->toBe(0)->and(Sede::withTrashed()->find($sede->getKey())->deleted_by)->toBe($this->actor->id);
    });
});

test('uq_sede_org existe: es el índice que referenciará la llave compuesta de eventos', function () {
    $columnas = collect(DB::select("SHOW INDEX FROM sedes WHERE Key_name = 'uq_sede_org'"))->sortBy('Seq_in_index');

    expect($columnas->pluck('Column_name')->values()->all())->toBe(['id_organizacion', 'id_sede'])
        ->and((int) $columnas->first()->Non_unique)->toBe(0);
});

test('la sede conoce su organización y la organización sus sedes, sin cruzar de inquilino', function () {
    $propia = Organizacion::factory()->create();
    $ajena = Organizacion::factory()->create();
    $sede = Sede::factory()->deOrganizacion($propia)->create();
    Sede::factory()->deOrganizacion($ajena)->create();

    Inquilino::como($propia, function () use ($propia, $ajena, $sede) {
        expect($sede->organizacion->is($propia))->toBeTrue()
            ->and($propia->sedes()->pluck('id_sede')->all())->toBe([$sede->getKey()])
            // El scope sigue puesto a través de la relación: desde A no se ven las sedes de B.
            ->and($ajena->sedes()->count())->toBe(0);
    });
});
