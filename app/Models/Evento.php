<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Evento de una organización. Tiene `id_organizacion` propio, así que lleva el Global Scope.
 *
 * NO son asignables en masa: la organización (la fija el trait desde el inquilino), el estado (todo evento
 * nace en Borrador y solo lo cambia la máquina de estados, RF-M1-08) ni `logo_path` (lo asigna el servicio
 * después de guardar el archivo, CLAUDE.md §3.7).
 */
#[Fillable(['id_tipo_evento', 'id_sede', 'nombre_evento', 'descripcion', 'fecha_inicio', 'fecha_fin', 'cupo', 'costo'])]
class Evento extends ModelBase
{
    use HasFactory, PerteneceAOrganizacion;

    protected $table = 'eventos';

    protected $primaryKey = 'id_evento';

    /**
     * Los mismos valores por omisión de la base, para que un modelo recién creado los tenga sin releerlo.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id_estado_evento' => EstadoEvento::BORRADOR,
        'costo' => 0,
    ];

    /**
     * El dinero es string (`decimal:2`), sin error de redondeo.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'cupo' => 'integer',
            'costo' => 'decimal:2',
        ];
    }
}
