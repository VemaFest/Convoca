<?php

use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Sede;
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
 * Inserta saltándose el modelo y la validación: así se prueba lo que la base hace cumplir sola.
 *
 * @param  array<string, mixed>  $cambios
 */
function insertarEventoCrudo(array $cambios = []): bool
{
    $base = Evento::factory()->create();

    return DB::table('eventos')->insert(array_merge([
        'id_organizacion' => $base->id_organizacion, 'id_tipo_evento' => $base->id_tipo_evento,
        'nombre_evento' => 'Crudo', 'fecha_inicio' => '2027-03-10 08:00:00', 'fecha_fin' => '2027-03-10 17:00:00',
        'created_by' => 1,
    ], $cambios));
}

test('la tabla existe con las columnas del esquema', function () {
    expect(Schema::hasColumns('eventos', [
        'id_evento', 'id_organizacion', 'id_tipo_evento', 'id_sede', 'id_estado_evento', 'nombre_evento', 'descripcion',
        'fecha_inicio', 'fecha_fin', 'cupo', 'costo', 'logo_path',
        'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue();
});

test('un evento nuevo nace en Borrador, sin sede, sin límite de cupo, gratuito y atribuido al actor', function () {
    $organizacion = Organizacion::factory()->create();
    $tipo = TipoEvento::factory()->deOrganizacion($organizacion)->create();
    (new EstadoEvento)->forceFill(['id_estado_evento' => EstadoEvento::BORRADOR, 'nombre_estado_evento' => 'Borrador'])->save();

    Inquilino::como($organizacion, function () use ($tipo, $organizacion) {
        $evento = Evento::create([
            'id_tipo_evento' => $tipo->getKey(), 'nombre_evento' => 'Retiro anual',
            'fecha_inicio' => '2027-03-10 08:00', 'fecha_fin' => '2027-03-12 17:00',
        ]);
        $guardado = $evento->fresh();

        foreach ([$evento, $guardado] as $modelo) {
            expect($modelo->id_estado_evento)->toBe(EstadoEvento::BORRADOR)->and($modelo->costo)->toBe('0.00');
        }

        expect($guardado->id_organizacion)->toBe($organizacion->id_organizacion)
            ->and($guardado->id_sede)->toBeNull()
            ->and($guardado->cupo)->toBeNull()
            ->and($guardado->fecha_fin->format('Y-m-d H:i'))->toBe('2027-03-12 17:00')
            ->and($guardado->created_by)->toBe($this->actor->id);
    });
});

describe('los CHECK de la base', function () {
    test('aceptan los bordes: termina cuando empieza, cupo uno y costo cero', function () {
        expect(insertarEventoCrudo(['fecha_fin' => '2027-03-10 08:00:00', 'cupo' => 1, 'costo' => 0]))->toBeTrue();
    });

    test('rechazan lo que está fuera', function (array $cambios, string $restriccion) {
        expect(fn () => insertarEventoCrudo($cambios))->toThrow(QueryException::class, $restriccion);
    })->with([
        'fin antes del inicio' => [['fecha_fin' => '2027-03-10 07:59:59'], 'chk_evento_fechas'],
        'cupo cero' => [['cupo' => 0], 'chk_evento_cupo'],
        'cupo negativo' => [['cupo' => -1], 'chk_evento_cupo'],
        'costo negativo' => [['costo' => -0.01], 'chk_evento_costo'],
    ]);
});

describe('las llaves foráneas compuestas (RN-01)', function () {
    test('la base rechaza el tipo de otra organización', function () {
        $ajeno = TipoEvento::factory()->create();

        expect(fn () => insertarEventoCrudo(['id_tipo_evento' => $ajeno->getKey()]))->toThrow(QueryException::class, 'foreign key');
    });

    test('la base rechaza la sede de otra organización', function () {
        $ajena = Sede::factory()->create();

        expect(fn () => insertarEventoCrudo(['id_sede' => $ajena->getKey()]))->toThrow(QueryException::class, 'foreign key');
    });
});

test('la factory con sede y sin organización elegida arma todo dentro de la misma', function () {
    $evento = Evento::factory()->conSede()->create();

    Inquilino::como($evento->id_organizacion, function () use ($evento) {
        expect(Sede::find($evento->id_sede))->not->toBeNull()->and(TipoEvento::find($evento->id_tipo_evento))->not->toBeNull();
    });
});

test('la organización, el estado, el logo y la auditoría no se asignan en masa', function () {
    $evento = new Evento([
        'nombre_evento' => 'Retiro', 'id_organizacion' => 5, 'id_estado_evento' => EstadoEvento::ABIERTO,
        'logo_path' => '../../.env', 'created_by' => 999, 'deleted_by' => 999,
    ]);

    expect($evento->id_organizacion)->toBeNull()
        ->and($evento->id_estado_evento)->toBe(EstadoEvento::BORRADOR)
        ->and($evento->logo_path)->toBeNull()
        ->and($evento->created_by)->toBeNull()
        ->and($evento->deleted_by)->toBeNull();
});

test('el Global Scope separa los eventos de cada organización', function () {
    $propia = Organizacion::factory()->create();
    $mio = Evento::factory()->deOrganizacion($propia)->create();
    Evento::factory()->create();

    Inquilino::como($propia, fn () => expect(Evento::pluck('id_evento')->all())->toBe([$mio->getKey()]));
});

test('borrar es suave y queda atribuido al actor', function () {
    $evento = Evento::factory()->create();

    Inquilino::como($evento->id_organizacion, function () use ($evento) {
        $evento->delete();

        expect(Evento::count())->toBe(0)->and(Evento::withTrashed()->find($evento->getKey())->deleted_by)->toBe($this->actor->id);
    });
});

test('el evento conoce su organización, tipo, sede y estado, y cada uno sus eventos', function () {
    $organizacion = Organizacion::factory()->create();
    $evento = Evento::factory()->deOrganizacion($organizacion)->conSede()->create();
    Evento::factory()->create();

    Inquilino::como($organizacion, function () use ($evento, $organizacion) {
        expect($evento->organizacion->is($organizacion))->toBeTrue()
            ->and($evento->tipoEvento->getKey())->toBe($evento->id_tipo_evento)
            ->and($evento->sede->getKey())->toBe($evento->id_sede)
            ->and($evento->estado->nombre_estado_evento)->toBe('Borrador');

        foreach ([$organizacion, $evento->tipoEvento, $evento->sede] as $padre) {
            expect($padre->eventos()->pluck('id_evento')->all())->toBe([$evento->getKey()]);
        }
    });
});

test('desde otra organización las relaciones no traen sus eventos', function () {
    $evento = Evento::factory()->conSede()->create();
    $otra = Organizacion::factory()->create();
    [$tipo, $sede, $dueña] = Inquilino::como($evento->id_organizacion, fn () => [$evento->tipoEvento, $evento->sede, $evento->organizacion]);

    Inquilino::como($otra, function () use ($tipo, $sede, $dueña) {
        expect($dueña->eventos()->count())->toBe(0)
            ->and($tipo->eventos()->count())->toBe(0)
            ->and($sede->eventos()->count())->toBe(0)
            ->and(EstadoEvento::find(EstadoEvento::BORRADOR)->eventos()->count())->toBe(0);
    });
});

test('el evento sigue mostrando su tipo y su sede aunque estén en la papelera', function () {
    $evento = Evento::factory()->conSede()->create();

    Inquilino::como($evento->id_organizacion, function () use ($evento) {
        TipoEvento::findOrFail($evento->id_tipo_evento)->delete();
        Sede::findOrFail($evento->id_sede)->delete();
        $releido = Evento::findOrFail($evento->getKey());

        expect($releido->tipoEvento?->getKey())->toBe($evento->id_tipo_evento)->and($releido->sede?->getKey())->toBe($evento->id_sede);
    });
});
