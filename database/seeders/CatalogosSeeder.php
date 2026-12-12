<?php

namespace Database\Seeders;

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\EstadoTarea;
use App\Models\MetodoPago;
use App\Models\ModalidadCobro;
use App\Models\ModelBase;
use App\Models\RolComite;
use App\Models\Sexo;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Siembra los siete catálogos con los valores de la fase 7 de
 * docs/convoca_db_v2.sql. Los ids son fijos porque otras tablas dependen de
 * ellos (por ejemplo, el estado 1 de evento es Borrador). Es repetible: no
 * duplica ni modifica lo que ya existe.
 */
class CatalogosSeeder extends Seeder
{
    /**
     * @var array<class-string<ModelBase>, array<int, string>>
     */
    public const CATALOGOS = [
        Sexo::class => [1 => 'Masculino', 2 => 'Femenino'],
        ModalidadCobro::class => [1 => 'Gratuito', 2 => 'Mensual', 3 => 'Anual', 4 => 'Por evento'],
        EstadoEvento::class => [1 => 'Borrador', 2 => 'Abierto', 3 => 'Cerrado', 4 => 'Finalizado', 5 => 'Cancelado'],
        EstadoInscripcion::class => [1 => 'Pendiente', 2 => 'Confirmada', 3 => 'Lista de espera', 4 => 'Cancelada'],
        MetodoPago::class => [1 => 'Efectivo', 2 => 'Transferencia', 3 => 'Depósito', 4 => 'Otro'],
        RolComite::class => [1 => 'Coordinador', 2 => 'Miembro'],
        EstadoTarea::class => [1 => 'Pendiente', 2 => 'En proceso', 3 => 'Completada', 4 => 'Cancelada'],
    ];

    public function run(): void
    {
        $actor = User::whereNull('id_organizacion')->orderBy('id')->first()
            ?? throw new LogicException('Falta el Superadministrador: ejecuta SuperadministradorSeeder primero.');

        Auth::setUser($actor);

        try {
            foreach (self::CATALOGOS as $modelo => $valores) {
                $this->sembrar(new $modelo, $valores);
            }
        } finally {
            Auth::forgetGuards();
        }
    }

    /**
     * @param  array<int, string>  $valores
     */
    private function sembrar(ModelBase $modelo, array $valores): void
    {
        $llave = $modelo->getKeyName();
        $columnaNombre = $modelo->getFillable()[0];

        foreach ($valores as $id => $nombre) {
            if ($modelo->newQuery()->withTrashed()->whereKey($id)->exists()) {
                continue;
            }

            $registro = $modelo->newInstance();
            $registro->forceFill([$llave => $id, $columnaNombre => $nombre])->save();
        }
    }
}
