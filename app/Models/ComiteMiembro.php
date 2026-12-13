<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnComite;
use Database\Factories\ComiteMiembroFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Una persona en el equipo de un comité (RF-M5-02), con su rol en él. El comité sale de la relación y el
 * participante lo pone el servicio: ninguno es asignable en masa.
 */
#[Fillable(['id_rol_comite'])]
class ComiteMiembro extends ModelBase
{
    /** @use HasFactory<ComiteMiembroFactory> */
    use HasFactory, PerteneceAUnComite;

    protected $table = 'comite_miembros';

    protected $primaryKey = 'id_miembro';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id_rol_comite' => RolComite::MIEMBRO,
    ];

    protected static function booted(): void
    {
        parent::booted(); // la auditoría

        // RN-02: el participante es de la organización del evento del comité. Se compara explícito porque bajo
        // `entreOrganizaciones()` no hay scope que lo impida.
        static::creating(function (self $miembro): void {
            $delEvento = Evento::query()->whereKey(ComiteEvento::query()->whereKey($miembro->id_comite)->value('id_evento'))->value('id_organizacion');

            if (! Participante::query()->whereKey($miembro->id_participante)->where('id_organizacion', $delEvento)->exists()) {
                throw new LogicException('No se puede sumar a un participante que no es de la organización del evento.');
            }
        });

        static::updating(function (self $miembro): void {
            if ($miembro->isDirty('id_participante')) {
                throw new LogicException('El participante de un miembro no se puede cambiar.');
            }
        });
    }

    /**
     * Las tareas a su cargo.
     *
     * @return HasMany<TareaComite, $this>
     */
    public function tareas(): HasMany
    {
        return $this->hasMany(TareaComite::class, 'id_miembro', 'id_miembro');
    }

    /**
     * Con `withTrashed()`: un miembro de un comité ya cerrado sigue nombrando a quien después se eliminó.
     *
     * @return BelongsTo<Participante, $this>
     */
    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class, 'id_participante', 'id_participante')->withTrashed();
    }

    /**
     * @return BelongsTo<RolComite, $this>
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(RolComite::class, 'id_rol_comite', 'id_rol_comite')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['id_rol_comite' => 'integer'];
    }
}
