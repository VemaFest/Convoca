<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Para las entidades hijas de un participante, que no tienen `id_organizacion` (CLAUDE.md §3.1): solo se ve lo que
 * cuelga de un participante visible. El `whereHas` hereda los scopes de `Participante`, igual que `DelEventoScope`
 * con los del evento. El modelo necesita la relación `participante()`.
 */
class DelParticipanteScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereHas('participante');
    }
}
