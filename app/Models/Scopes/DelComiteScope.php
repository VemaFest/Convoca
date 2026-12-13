<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Para las entidades hijas de un comité (CLAUDE.md §3.1): solo se ve lo que cuelga de un comité visible. El
 * `whereHas` hereda los scopes de `ComiteEvento` y, por él, los de `Evento`: organización, fallo cerrado y que lo
 * de un comité o un evento en la papelera no aparezca. El modelo necesita la relación `comite()`.
 */
class DelComiteScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereHas('comite');
    }
}
