<?php

namespace App\Models\Concerns;

use App\Models\Inscripcion;
use App\Models\Scopes\DeLaInscripcionScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Para las entidades hijas de una inscripción: las filtra por ella y no deja colgarlas de una ajena.
 *
 * `id_inscripcion` no es asignable en masa: se crea desde la relación (`$inscripcion->pagos()->create()`).
 */
trait PerteneceAUnaInscripcion
{
    public static function bootPerteneceAUnaInscripcion(): void
    {
        static::addGlobalScope(new DeLaInscripcionScope);

        static::creating(function (self $modelo): void {
            if (! Inscripcion::query()->whereKey($modelo->id_inscripcion)->exists()) {
                throw new LogicException('No se puede crear '.class_basename($modelo).' en una inscripción que no es de la organización.');
            }
        });

        static::updating(function (self $modelo): void {
            if ($modelo->isDirty('id_inscripcion')) {
                throw new LogicException('La inscripción de '.class_basename($modelo).' no se puede cambiar.');
            }
        });
    }

    /**
     * @return BelongsTo<Inscripcion, $this>
     */
    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'id_inscripcion', 'id_inscripcion');
    }
}
