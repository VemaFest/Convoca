<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Solo se ve lo que cuelga de una inscripción visible: el `whereHas` hereda `DelEventoScope`, y por él la
 * organización. El modelo necesita la relación `inscripcion()`.
 */
class DeLaInscripcionScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereHas('inscripcion');
    }
}
