<?php

use App\Models\Organizacion;
use App\Models\TipoEvento;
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
 * @return array<int, array{unico: bool, columnas: array<int, string>}>
 */
function indicesDeTiposEvento(): array
{
    return collect(DB::select('SHOW INDEX FROM catalogo_tipos_evento'))
        ->groupBy('Key_name')
        ->map(fn ($filas) => ['unico' => (int) $filas->first()->Non_unique === 0, 'columnas' => $filas->sortBy('Seq_in_index')->pluck('Column_name')->all()])
        ->all();
}

test('la tabla existe con las columnas del esquema', function () {
    expect(Schema::hasColumns('catalogo_tipos_evento', [
        'id_tipo_evento', 'id_organizacion', 'nombre_tipo_evento',
        'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue();
});

test('un tipo de evento nuevo guarda su organización y al actor como creador', function () {
    $organizacion = Organizacion::factory()->create();

    $tipo = TipoEvento::factory()->deOrganizacion($organizacion)->create()->refresh();

    expect($tipo->id_organizacion)->toBe($organizacion->id_organizacion)
        ->and($tipo->created_by)->toBe($this->actor->id)
        ->and($tipo->updated_by)->toBeNull()
        ->and($tipo->organizacion->is($organizacion))->toBeTrue();
});

describe('los dos UNIQUE del esquema', function () {
    test('existen con sus nombres y sus columnas, en ese orden', function () {
        $indices = indicesDeTiposEvento();

        expect($indices)->toHaveKeys(['uq_tipo_evento_org', 'uq_tipo_evento_nombre'])
            ->and($indices['uq_tipo_evento_org'])->toBe(['unico' => true, 'columnas' => ['id_organizacion', 'id_tipo_evento']])
            ->and($indices['uq_tipo_evento_nombre'])->toBe(['unico' => true, 'columnas' => ['id_organizacion', 'nombre_tipo_evento']]);
    });

    test('uq_tipo_evento_org no es redundante: es el que referenciará la llave compuesta de eventos', function () {
        // Un UNIQUE sobre (id_organizacion, id_tipo_evento), distinto de la llave primaria.
        $primaria = collect(DB::select("SHOW INDEX FROM catalogo_tipos_evento WHERE Key_name = 'PRIMARY'"))->pluck('Column_name')->all();

        expect($primaria)->toBe(['id_tipo_evento'])
            ->and(indicesDeTiposEvento()['uq_tipo_evento_org']['columnas'])->not->toBe($primaria);
    });

    test('el nombre es único dentro de una organización', function () {
        $organizacion = Organizacion::factory()->create();
        TipoEvento::factory()->deOrganizacion($organizacion)->create(['nombre_tipo_evento' => 'Retiro']);

        expect(fn () => TipoEvento::factory()->deOrganizacion($organizacion)->create(['nombre_tipo_evento' => 'Retiro']))
            ->toThrow(QueryException::class);
    });

    test('el mismo nombre se puede usar en otra organización', function () {
        TipoEvento::factory()->create(['nombre_tipo_evento' => 'Retiro']);
        TipoEvento::factory()->create(['nombre_tipo_evento' => 'Retiro']);

        expect(Inquilino::entreOrganizaciones(fn () => TipoEvento::where('nombre_tipo_evento', 'Retiro')->count()))->toBe(2);
    });

    test('el nombre de un tipo borrado sigue ocupado: el UNIQUE cuenta la papelera', function () {
        $organizacion = Organizacion::factory()->create();
        TipoEvento::factory()->deOrganizacion($organizacion)->create(['nombre_tipo_evento' => 'Retiro'])->delete();

        expect(fn () => TipoEvento::factory()->deOrganizacion($organizacion)->create(['nombre_tipo_evento' => 'Retiro']))
            ->toThrow(QueryException::class);
    });
});

test('la organización es una llave foránea: no admite una que no existe', function () {
    expect(fn () => Inquilino::como(99999, function () {
        $tipo = new TipoEvento(['nombre_tipo_evento' => 'Fantasma']);
        $tipo->save();
    }))->toThrow(QueryException::class);
});

test('la columna id_organizacion es INT sin signo, igual que la llave que referencia', function () {
    $tipo = collect(DB::select(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?)',
        ['catalogo_tipos_evento', 'id_organizacion', 'id_tipo_evento']
    ))->pluck('COLUMN_TYPE');

    expect($tipo)->toHaveCount(2);
    foreach ($tipo as $definicion) {
        expect($definicion)->toContain('unsigned')->not->toContain('bigint');
    }
});

test('la organización y el actor no se asignan en masa', function () {
    $otra = Organizacion::factory()->create();

    $tipo = new TipoEvento(['nombre_tipo_evento' => 'Retiro', 'id_organizacion' => $otra->id_organizacion, 'created_by' => 999]);

    expect($tipo->id_organizacion)->toBeNull()->and($tipo->created_by)->toBeNull();
});

test('actualizar con id_organizacion no mueve el registro a otra organización (asignación en masa)', function () {
    $propia = Organizacion::factory()->create();
    $ajena = Organizacion::factory()->create();
    $tipo = TipoEvento::factory()->deOrganizacion($propia)->create();

    Inquilino::como($propia, fn () => $tipo->update(['nombre_tipo_evento' => 'Renombrado', 'id_organizacion' => $ajena->id_organizacion]));

    $fila = DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $tipo->getKey())->first();
    expect($fila->id_organizacion)->toBe($propia->id_organizacion)->and($fila->nombre_tipo_evento)->toBe('Renombrado');
});

test('asignar otra organización directamente y guardar lanza: el guard de updating es la segunda barrera', function () {
    $propia = Organizacion::factory()->create();
    $ajena = Organizacion::factory()->create();
    $tipo = TipoEvento::factory()->deOrganizacion($propia)->create();

    $tipo->id_organizacion = $ajena->id_organizacion;

    expect(fn () => Inquilino::como($propia, fn () => $tipo->save()))->toThrow(LogicException::class, 'no se puede cambiar');
    expect(DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $tipo->getKey())->value('id_organizacion'))->toBe($propia->id_organizacion);
});

test('el nombre admite hasta 80 caracteres, como el esquema', function () {
    expect(TipoEvento::factory()->create(['nombre_tipo_evento' => str_repeat('n', 80)])->exists)->toBeTrue();

    expect(fn () => TipoEvento::factory()->create(['nombre_tipo_evento' => str_repeat('n', 81)]))->toThrow(QueryException::class);
});

test('borrar es suave y queda atribuido al actor', function () {
    $organizacion = Organizacion::factory()->create();
    $tipo = TipoEvento::factory()->deOrganizacion($organizacion)->create();

    Inquilino::como($organizacion, function () use ($tipo) {
        $tipo->delete();

        $this->assertDatabaseHas('catalogo_tipos_evento', ['id_tipo_evento' => $tipo->id_tipo_evento]);
        expect(TipoEvento::withTrashed()->find($tipo->id_tipo_evento)->deleted_by)->toBe($this->actor->id)->and(TipoEvento::count())->toBe(0);
    });
});

test('sin un actor autenticado no se puede crear un tipo de evento', function () {
    $organizacion = Organizacion::factory()->create();
    auth()->logout();

    $tipo = new TipoEvento(['nombre_tipo_evento' => 'Retiro']);

    expect(fn () => Inquilino::como($organizacion, fn () => $tipo->save()))->toThrow(LogicException::class, 'actor');
});
