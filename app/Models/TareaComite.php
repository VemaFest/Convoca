<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnComite;
use Database\Factories\TareaComiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una tarea de un comité (RF-M5-05). No son asignables en masa: el comité (sale de la relación), el responsable
 * (lo pone el servicio, que comprueba que sea del comité) ni el estado (solo lo cambia su máquina de estados).
 */
#[Fillable(['titulo', 'descripcion', 'fecha_limite'])]
class TareaComite extends ModelBase
{
    /** @use HasFactory<TareaComiteFactory> */
    use HasFactory, PerteneceAUnComite;

    /** ERS §Estados: Pendiente → En proceso → Completada; cualquiera → Cancelada, que es el final. */
    public const TRANSICIONES = [
        EstadoTarea::PENDIENTE => [EstadoTarea::EN_PROCESO, EstadoTarea::CANCELADA],
        EstadoTarea::EN_PROCESO => [EstadoTarea::COMPLETADA, EstadoTarea::CANCELADA],
        EstadoTarea::COMPLETADA => [EstadoTarea::CANCELADA],
        EstadoTarea::CANCELADA => [],
    ];

    protected $table = 'tareas_comite';

    protected $primaryKey = 'id_tarea';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id_estado_tarea' => EstadoTarea::PENDIENTE,
    ];

    /**
     * El miembro a cargo, si tiene (RF-M5-06).
     *
     * @return BelongsTo<ComiteMiembro, $this>
     */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(ComiteMiembro::class, 'id_miembro', 'id_miembro');
    }

    /**
     * @return BelongsTo<EstadoTarea, $this>
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoTarea::class, 'id_estado_tarea', 'id_estado_tarea')->withTrashed();
    }

    /**
     * La misma regla que `estaVencida()`, para filtrar y contar en la base.
     *
     * @param  Builder<TareaComite>  $consulta
     */
    public function scopeVencidas(Builder $consulta): void
    {
        $consulta->where('fecha_limite', '<', today()->toDateString())->whereNotIn('id_estado_tarea', EstadoTarea::CERRADOS);
    }

    public function puedePasarA(int $estado): bool
    {
        return in_array($estado, self::TRANSICIONES[$this->id_estado_tarea], true);
    }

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
