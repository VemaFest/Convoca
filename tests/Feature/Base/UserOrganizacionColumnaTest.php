<?php

use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('users.id_organizacion es INT sin signo y admite nulo, igual que la llave a la que apunta', function () {
    $columna = collect(DB::select(
        'SELECT COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        ['users', 'id_organizacion']
    ))->first();

    expect($columna->COLUMN_TYPE)->toContain('int')->toContain('unsigned')->not->toContain('bigint')
        ->and($columna->IS_NULLABLE)->toBe('YES');
});

test('es una llave foránea a organizaciones: no admite una organización que no existe', function () {
    $fk = DB::select(
        'SELECT REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
        ['users', 'id_organizacion']
    );

    expect($fk)->toHaveCount(1)->and($fk[0]->REFERENCED_TABLE_NAME)->toBe('organizaciones');

    expect(fn () => User::factory()->create(['id_organizacion' => 99999]))->toThrow(QueryException::class);
});

test('un usuario puede quedar sin organización: es el Superadministrador', function () {
    $usuario = User::factory()->superadministrador()->create()->refresh();

    expect($usuario->id_organizacion)->toBeNull();
});

test('un usuario de organización apunta a ella, y la organización se puede borrar sin perder al usuario', function () {
    $usuario = User::factory()->create();
    $organizacion = Organizacion::findOrFail($usuario->id_organizacion);

    $this->actingAs($usuario);
    $organizacion->delete();

    expect($usuario->refresh()->organizacion->trashed())->toBeTrue();
});

test('users.id es INT sin signo, como dice el esquema, para que las llaves hacia users compilen', function () {
    $tipo = DB::scalar(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        ['users', 'id']
    );

    expect($tipo)->toContain('int')->toContain('unsigned')->not->toContain('bigint');
});

test('las tablas que guardan el id de un usuario sin llave foránea lo comparan sin problema', function () {
    $usuario = User::factory()->superadministrador()->create();

    $token = $usuario->createToken('prueba');
    $this->actingAs($usuario);
    DB::table('sessions')->insert(['id' => 'sesion-de-prueba', 'user_id' => $usuario->id, 'payload' => '', 'last_activity' => time()]);

    expect($usuario->tokens()->count())->toBe(1)
        ->and($token->accessToken->tokenable->is($usuario))->toBeTrue()
        ->and(DB::table('sessions')->join('users', 'users.id', '=', 'sessions.user_id')->where('sessions.id', 'sesion-de-prueba')->value('users.username'))->toBe($usuario->username);
});

test('ninguna migración le agrega columnas a users fuera de su create; solo se declara la llave hacia participantes', function () {
    // CLAUDE.md §2: esa llave va dentro del create de participantes, donde ambas tablas ya existen.
    $bloques = collect(glob(database_path('migrations/*.php')))->mapWithKeys(function (string $archivo) {
        preg_match_all("/Schema::table\(\s*'users'.*?\{(.*?)\}\);/s", file_get_contents($archivo), $encontrados);

        return [basename($archivo) => $encontrados[1]];
    })->filter();

    expect($bloques->keys()->all())->toHaveCount(1)
        ->and($bloques->keys()->first())->toContain('create_participantes_table');

    foreach ($bloques->flatten() as $cuerpo) {
        preg_match_all('/\$table->(\w+)\(/', $cuerpo, $llamadas);

        expect(array_diff($llamadas[1], ['foreign', 'dropForeign']))->toBe([]);
    }
});
