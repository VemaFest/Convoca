<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Sede de una organización: un lugar que varios eventos pueden reutilizar.
 *
 * Tiene `id_organizacion` propio, así que lleva el Global Scope de organización.
 * La organización NO es asignable en masa: la fija el trait al crear, a partir del
 * inquilino, nunca la petición.
 */
#[Fillable(['nombre_sede', 'direccion', 'latitud', 'longitud'])]
class Sede extends ModelBase
{
    use HasFactory, PerteneceAOrganizacion;

    protected $table = 'sedes';

    protected $primaryKey = 'id_sede';

    /**
     * DECIMAL(9,6): Laravel las devuelve como string, sin error de redondeo.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitud' => 'decimal:6',
            'longitud' => 'decimal:6',
        ];
    }
}
