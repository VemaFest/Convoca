<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('la aplicación usa la zona horaria del proyecto', function () {
    expect(config('app.timezone'))->toBe('America/Tegucigalpa');
});

test('TIMESTAMP y DATETIME devuelven la misma hora local', function () {
    Schema::create('prueba_zona_horaria', function (Blueprint $table) {
        $table->id();
        $table->timestamp('created_at')->nullable();
        $table->dateTime('fecha_inicio')->nullable();
        $table->temporary();
    });

    $ahora = now();
    DB::table('prueba_zona_horaria')->insert([
        'created_at' => $ahora,
        'fecha_inicio' => $ahora,
    ]);

    $fila = DB::table('prueba_zona_horaria')->first();

    expect($fila->created_at)->toBe($fila->fecha_inicio)
        ->and($fila->created_at)->toBe($ahora->format('Y-m-d H:i:s'));
});
