<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnComite;
use Database\Factories\TareaComiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Una tarea de un comité (RF-M5-05). No son asignables en masa: el comité (sale de la relación), el responsable
 * (lo pone el servicio, que comprueba que sea del comité) ni el estado (solo lo cambia su máquina de estados).
 */
#[Fillable(['titulo', 'descripcion', 'fecha_limite'])]
class TareaComite extends ModelBase
{
    /** @use HasFactory<TareaComiteFactory> */
    use HasFactory, PerteneceAUnComite;

    protected $table = 'tareas_comite';

    protected $primaryKey = 'id_tarea';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id_estado_tarea' => EstadoTarea::PENDIENTE,
    ];

    /**
     * RF-M5-09: la fecha límite pasó y la tarea sigue abierta. El día límite todavía no está vencida.
     */
    public function estaVencida(): bool
    {
        return $this->fecha_limite !== null
            && $this->fecha_limite->lt(today())
            && ! in_array($this->id_estado_tarea, EstadoTarea::CERRADOS, true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_estado_tarea' => 'integer',
            'id_miembro' => 'integer',
            'fecha_limite' => 'date',
        ];
    }
}
