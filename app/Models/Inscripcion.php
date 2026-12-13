<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnEvento;
use Database\Factories\InscripcionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Un participante inscrito en un evento (RF-M3-01). Se filtra por el evento (`DelEventoScope`).
 *
 * NO son asignables en masa: el evento (sale de la relación), el participante y el monto (los pone el servicio;
 * el monto es el costo copiado al inscribir, RN-06), el estado (solo lo cambia la máquina de estados) ni el
 * `codigo_qr`.
 */
#[Fillable(['fecha_inscripcion', 'observaciones'])]
class Inscripcion extends ModelBase
{
    /** @use HasFactory<InscripcionFactory> */
    use HasFactory, PerteneceAUnEvento;

    protected $table = 'inscripciones';

    protected $primaryKey = 'id_inscripcion';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id_estado_inscripcion' => EstadoInscripcion::PENDIENTE,
        'monto' => 0,
    ];

    protected static function booted(): void
    {
        parent::booted(); // la auditoría

        // RF-M3-09 / RN-01: el participante es de la organización del evento. Se compara explícito porque bajo
        // `entreOrganizaciones()` no hay scope que lo impida.
        static::creating(function (self $inscripcion): void {
            $delEvento = Evento::query()->whereKey($inscripcion->id_evento)->value('id_organizacion');

            if (! Participante::query()->whereKey($inscripcion->id_participante)->where('id_organizacion', $delEvento)->exists()) {
                throw new LogicException('No se puede inscribir a un participante que no es de la organización del evento.');
            }
        });

        static::updating(function (self $inscripcion): void {
            if ($inscripcion->isDirty('id_participante')) {
                throw new LogicException('El participante de una inscripción no se puede cambiar.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_estado_inscripcion' => 'integer',
            'monto' => 'decimal:2',
            'fecha_inscripcion' => 'date',
        ];
    }

    /**
     * Con `withTrashed()`: la inscripción cancelada de un participante que se borró después lo sigue nombrando.
     *
     * @return BelongsTo<Participante, $this>
     */
    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class, 'id_participante', 'id_participante')->withTrashed();
    }

    /**
     * @return BelongsTo<EstadoInscripcion, $this>
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoInscripcion::class, 'id_estado_inscripcion', 'id_estado_inscripcion')->withTrashed();
    }
}
