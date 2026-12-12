<?php

namespace App\Models\Scopes;

use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Restringe toda consulta de una entidad con dueño a la organización del
 * inquilino (RNF-08, RN-01, RN-02).
 *
 * FALLA CERRADO: si no hay inquilino, la consulta no devuelve nada y deja un
 * aviso en el log. Fallar abierto es exactamente cómo se filtran los datos entre
 * organizaciones, y un resultado vacío silencioso en producción es
 * indistinguible de «no hay datos».
 *
 * La única excepción es `Inquilino::entreOrganizaciones()`, que solo abre un
 * Superadministrador. Nadie más quita este scope.
 */
class OrganizacionScope implements Scope
{
    /**
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (Inquilino::sinRestriccion()) {
            return;
        }

        $inquilino = Inquilino::id();

        if ($inquilino === null) {
            Log::warning('Consulta sin inquilino: se devuelve vacío. Revisá que haya un usuario con organización o que el Superadministrador haya entrado a una.', [
                'modelo' => $model::class,
                'usuario' => Auth::id(),
                'ruta' => request()->path(),
            ]);

            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('id_organizacion'), $inquilino);
    }
}
