<?php

namespace App\Models\Concerns;

use App\Models\Participante;
use App\Models\Scopes\DelParticipanteScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Para las entidades hijas de un participante: las filtra por él y no deja colgarlas de uno ajeno.
 *
 * - Al crear, el participante tiene que ser visible: de la organización en la que se actúa y fuera de la papelera.
 * - Una vez creada, no cambia de participante.
 *
 * `id_participante` no es asignable en masa: se crea desde la relación (`$participante->contactos()->create()`).
 */
trait PerteneceAUnParticipante
{
    public static function bootPerteneceAUnParticipante(): void
    {
        static::addGlobalScope(new DelParticipanteScope);

        static::creating(function (self $modelo): void {
            if (! Participante::query()->whereKey($modelo->id_participante)->exists()) {
                throw new LogicException('No se puede crear '.class_basename($modelo).' en un participante que no es de la organización.');
            }
        });

        static::updating(function (self $modelo): void {
            if ($modelo->isDirty('id_participante')) {
                throw new LogicException('El participante de '.class_basename($modelo).' no se puede cambiar.');
            }
        });
    }

    /**
     * @return BelongsTo<Participante, $this>
     */
    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class, 'id_participante', 'id_participante');
    }
}
