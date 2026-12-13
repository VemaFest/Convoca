<?php

namespace App\Queries;

use App\Models\Organizacion;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de organizaciones (web y API). La
 * organización es el inquilino: no lleva Global Scope, y quién la ve lo decide
 * la policy antes de llegar acá.
 *
 * El listado cuenta eventos y participantes de cada una (RF-M0-06): son tablas con dueño, así que va por
 * `Inquilino::entreOrganizaciones()`, que solo abre un Superadministrador. Sin eso, los conteos saldrían en cero, o
 * solo con los de la organización en la que esté actuando.
 */
class OrganizacionQuery
{
    /**
     * @param  array{q?: ?string, id_plan?: ?string, activa?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Organizacion>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        // `withCount` aplica los scopes al armarse, no al ejecutarse: tiene que ir adentro del cierre.
        return Inquilino::entreOrganizaciones(fn () => $this->filtrar(Organizacion::query()->with(['plan', 'modalidad'])->withCount(['eventos', 'participantes']), $filtros)
            ->orderBy('id_organizacion')
            ->paginate($porPagina)
            ->withQueryString());
    }

    /**
     * Organizaciones en la papelera, con los mismos filtros que el listado.
     *
     * @param  array{q?: ?string, id_plan?: ?string, activa?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Organizacion>
     */
    public function paginarPapelera(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar(Organizacion::onlyTrashed()->with(['plan', 'modalidad']), $filtros)
            ->orderBy('id_organizacion')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<Organizacion>  $consulta
     * @param  array{q?: ?string, id_plan?: ?string, activa?: ?string}  $filtros
     * @return Builder<Organizacion>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $texto = '%'.$this->escaparLike($filtros['q']).'%';

                // Agrupado: el OR de la búsqueda no puede escapar de los demás filtros.
                $consulta->where(function ($grupo) use ($texto): void {
                    $grupo->where('nombre_organizacion', 'like', $texto)->orWhere('slug', 'like', $texto);
                });
            })
            ->when(filled($filtros['id_plan'] ?? null), function ($consulta) use ($filtros): void {
                $consulta->where('id_plan', (int) $filtros['id_plan']);
            })
            ->when(($filtros['activa'] ?? null) !== null, function ($consulta) use ($filtros): void {
                $consulta->where('activa', (bool) $filtros['activa']);
            });
    }

    /**
     * Los comodines del usuario se toman literales.
     */
    private function escaparLike(string $texto): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $texto);
    }
}
