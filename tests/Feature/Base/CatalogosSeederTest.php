<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\EstadoTarea;
use App\Models\MetodoPago;
use App\Models\ModalidadCobro;
use App\Models\RolComite;
use App\Models\Sexo;
use App\Models\User;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Auth;

test('el seeder crea los siete catálogos con los valores del esquema', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Sexo::pluck('nombre_sexo', 'id_sexo')->all())->toBe([1 => 'Masculino', 2 => 'Femenino'])
        ->and(ModalidadCobro::pluck('nombre_modalidad', 'id_modalidad')->all())
        ->toBe([1 => 'Gratuito', 2 => 'Mensual', 3 => 'Anual', 4 => 'Por evento'])
        ->and(EstadoEvento::pluck('nombre_estado_evento', 'id_estado_evento')->all())
        ->toBe([1 => 'Borrador', 2 => 'Abierto', 3 => 'Cerrado', 4 => 'Finalizado', 5 => 'Cancelado'])
        ->and(EstadoInscripcion::pluck('nombre_estado_inscripcion', 'id_estado_inscripcion')->all())
        ->toBe([1 => 'Pendiente', 2 => 'Confirmada', 3 => 'Lista de espera', 4 => 'Cancelada'])
        ->and(MetodoPago::pluck('nombre_metodo_pago', 'id_metodo_pago')->all())
        ->toBe([1 => 'Efectivo', 2 => 'Transferencia', 3 => 'Depósito', 4 => 'Otro'])
        ->and(RolComite::pluck('nombre_rol_comite', 'id_rol_comite')->all())
        ->toBe([1 => 'Coordinador', 2 => 'Miembro'])
        ->and(EstadoTarea::pluck('nombre_estado_tarea', 'id_estado_tarea')->all())
        ->toBe([1 => 'Pendiente', 2 => 'En proceso', 3 => 'Completada', 4 => 'Cancelada']);
});

test('los catálogos quedan firmados por el Superadministrador', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('username', 'superadmin')->firstOrFail();

    expect(Sexo::pluck('created_by')->unique()->all())->toBe([$admin->getKey()])
        ->and(EstadoEvento::first()->updated_by)->toBeNull();
});

test('el seeder no deja un usuario autenticado en el proceso', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Auth::id())->toBeNull();
});

test('el seeder es repetible y no duplica registros', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Sexo::count())->toBe(2)
        ->and(EstadoEvento::count())->toBe(5)
        ->and(User::count())->toBe(1);
});

test('sin Superadministrador el sembrado de catálogos falla de forma explícita', function () {
    $this->seed(CatalogosSeeder::class);
})->throws(LogicException::class);
