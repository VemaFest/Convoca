<?php

namespace App\Models\Concerns;

use App\Models\ComiteEvento;
use App\Models\Scopes\DelComiteScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Para las entidades hijas de un comité: las filtra por el comité y no deja colgarlas de uno ajeno.
 *
 * - Al crear, el comité tiene que ser visible: de un evento de la organización, sin papelera de por medio.
 * - Una vez creada, no cambia de comité.
 *
 * `id_comite` no es asignable en masa: se crea desde la relación (`$comite->miembros()->create()`).
 */
trait PerteneceAUnComite
{
    public static function bootPerteneceAUnComite(): void
    {
        static::addGlobalScope(new DelComiteScope);

        static::creating(function (self $modelo): void {
            if (! ComiteEvento::query()->whereKey($modelo->id_comite)->exists()) {
                throw new LogicException('No se puede crear '.class_basename($modelo).' en un comité que no es de la organización.');
            }
        });

        static::updating(function (self $modelo): void {
            if ($modelo->isDirty('id_comite')) {
                throw new LogicException('El comité de '.class_basename($modelo).' no se puede cambiar.');
            }
        });
    }

    /**
     * @return BelongsTo<ComiteEvento, $this>
     */
    public function comite(): BelongsTo
    {
        return $this->belongsTo(ComiteEvento::class, 'id_comite', 'id_comite');
    }
}
