<?php

namespace App\Models\Concerns;

use App\Models\Evento;
use App\Models\Scopes\DelEventoScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Para las entidades hijas de un evento: las filtra por el evento y no deja colgarlas de uno ajeno.
 *
 * - Al crear, el evento tiene que ser visible: de la organización en la que se actúa y fuera de la papelera.
 * - Una vez creada, no cambia de evento.
 *
 * `id_evento` no es asignable en masa: se crea desde la relación (`$evento->actividades()->create()`).
 */
trait PerteneceAUnEvento
{
    public static function bootPerteneceAUnEvento(): void
    {
        static::addGlobalScope(new DelEventoScope);

        static::creating(function (self $modelo): void {
            if (! Evento::query()->whereKey($modelo->id_evento)->exists()) {
                throw new LogicException('No se puede crear '.class_basename($modelo).' en un evento que no es de la organización.');
            }
        });

        static::updating(function (self $modelo): void {
            if ($modelo->isDirty('id_evento')) {
                throw new LogicException('El evento de '.class_basename($modelo).' no se puede cambiar.');
            }
        });
    }

    /**
     * @return BelongsTo<Evento, $this>
     */
    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class, 'id_evento', 'id_evento');
    }
}
