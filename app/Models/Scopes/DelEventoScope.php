<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Para las entidades hijas de un evento, que no tienen `id_organizacion` (CLAUDE.md §3.1): solo se ve lo que
 * cuelga de un evento visible. El `whereHas` aplica los scopes de `Evento`, así que hereda todo: la organización
 * del inquilino, el fallo cerrado sin inquilino, `entreOrganizaciones()` y que lo de un evento en la papelera
 * no aparezca. El modelo necesita la relación `evento()`.
 */
class DelEventoScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereHas('evento');
    }
}
