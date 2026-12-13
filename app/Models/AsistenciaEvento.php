<?php

namespace App\Models;

use Database\Factories\AsistenciaEventoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * La entrada de una inscripción al evento (RF-M4-02). Nada es asignable en masa: la inscripción sale de la
 * relación, y la hora y quien registra las pone el servicio, nunca la petición.
 */
class AsistenciaEvento extends ModelBase
{
    /** @use HasFactory<AsistenciaEventoFactory> */
    use HasFactory;

    protected $table = 'asistencias_evento';

    protected $primaryKey = 'id_asistencia';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_registrador' => 'integer',
            'fecha_hora_entrada' => 'datetime',
        ];
    }
}
