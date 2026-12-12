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
