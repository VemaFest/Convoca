<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnEvento;
use Database\Factories\InscripcionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use LogicException;

/**
 * Un participante inscrito en un evento (RF-M3-01). Se filtra por el evento (`DelEventoScope`).
 *
 * NO son asignables en masa: el evento (sale de la relación), el participante y el monto (los pone el servicio;
 * el monto es el costo copiado al inscribir, RN-06), el estado (solo lo cambia la máquina de estados) ni el
 * `codigo_qr`, que se genera solo al crear (RF-M3-02) y es lo que va en el gafete.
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

            $inscripcion->codigo_qr ??= self::tokenUnico();
        });

        static::updating(function (self $inscripcion): void {
            if ($inscripcion->isDirty('id_participante')) {
                throw new LogicException('El participante de una inscripción no se puede cambiar.');
            }
        });
    }

    /**
     * Aleatorio, de 64 caracteres y sin relación con el id. La comprobación va por el validador porque mira la
     * tabla entera (todas las organizaciones y la papelera), que es el alcance del `UNIQUE` de la base.
     */
    private static function tokenUnico(): string
    {
        do {
            $token = Str::random(64);
        } while (Validator::make(['codigo_qr' => $token], ['codigo_qr' => 'unique:inscripciones,codigo_qr'])->fails());

        return $token;
    }

    /** El token nunca llega de afuera: ni al crear ni al regenerar (RN-45). Lo guarda quien llama. */
    public function regenerarCodigo(): void
    {
        $this->codigo_qr = self::tokenUnico();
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

    /**
     * Los abonos, sin los anulados (RF-M3-15, RN-44).
     *
     * @return HasMany<Pago, $this>
     */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'id_inscripcion', 'id_inscripcion');
    }

    /**
     * Su entrada al evento, si no está anulada (RN-13: es una sola).
     *
     * @return HasOne<AsistenciaEvento, $this>
     */
    public function asistencia(): HasOne
    {
        return $this->hasOne(AsistenciaEvento::class, 'id_inscripcion', 'id_inscripcion');
    }
}
