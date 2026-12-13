<?php

namespace App\Queries;

use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Consulta compartida del listado de usuarios (web y API).
 *
 * `User` NO lleva Global Scope (CLAUDE.md §3.1): la autenticación consulta
 * `users` antes de que exista un inquilino. Por eso este listado filtra explícito
 * con `Inquilino::id()` y excluye a quien tiene `id_organizacion` nulo, para que
 * el Superadministrador no aparezca en el listado de ninguna organización. Sin
 * inquilino no devuelve nada (falla cerrado).
 */
class UserQuery
{
    /**
     * @param  array{q?: ?string, rol?: ?string}  $filtros
     * @return LengthAwarePaginator<int, User>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($this->base()->with(['roles', 'participante']), $filtros)
            ->orderBy('id')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Los usuarios de la organización en la que se actúa, y solo ellos.
     *
     * @return Builder<User>
     */
    public function base(): Builder
    {
        $inquilino = Inquilino::id();
        $consulta = User::query()->whereNotNull('id_organizacion');

        return $inquilino === null
            ? $consulta->whereRaw('1 = 0')
            : $consulta->where('id_organizacion', $inquilino);
    }

    /**
     * @param  Builder<User>  $consulta
     * @param  array{q?: ?string, rol?: ?string}  $filtros
     * @return Builder<User>
     */
    private function filtrar(Builder $consulta, array $filtros): Builder
    {
        return $consulta
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar.
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $texto = '%'.$this->escaparLike($filtros['q']).'%';

                // Agrupado: el OR de la búsqueda no puede escapar de los demás filtros.
                $consulta->where(function ($grupo) use ($texto): void {
                    $grupo->where('name', 'like', $texto)->orWhere('username', 'like', $texto);
                });
            })
            ->when(filled($filtros['rol'] ?? null), function ($consulta) use ($filtros): void {
                $consulta->whereHas('roles', fn ($roles) => $roles->where('name', $filtros['rol']));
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
