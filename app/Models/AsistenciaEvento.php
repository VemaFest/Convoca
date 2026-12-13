<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnaInscripcion;
use Database\Factories\AsistenciaEventoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La entrada de una inscripción al evento (RF-M4-02). Se filtra por la inscripción, y por ella por el evento. Nada es asignable en masa: la inscripción sale de la
 * relación, y la hora y quien registra las pone el servicio, nunca la petición.
 */
class AsistenciaEvento extends ModelBase
{
    /** @use HasFactory<AsistenciaEventoFactory> */
    use HasFactory, PerteneceAUnaInscripcion;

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

    /**
     * @return BelongsTo<User, $this>
     */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_registrador');
    }
}
