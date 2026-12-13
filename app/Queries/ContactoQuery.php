<?php

namespace App\Queries;

use App\Models\ContactoEmergencia;
use App\Models\Participante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Los contactos de un participante, compartida por la web y la API, en el orden en que se registraron.
 *
 * Filtros: `q` (nombre, parentesco o teléfono) y un rango `desde`–`hasta` sobre la fecha de registro; en la
 * papelera, sobre la de eliminación.
 */
class ContactoQuery
{
    /**
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ContactoEmergencia>
     */
    public function paginar(Participante $participante, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($participante->contactos(), $filtros, 'created_at')
            ->orderBy('id_contacto')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return LengthAwarePaginator<int, ContactoEmergencia>
     */
    public function paginarPapelera(Participante $participante, array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->filtrar($participante->contactos()->onlyTrashed(), $filtros, 'deleted_at')
            ->orderBy('id_contacto')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  Builder<ContactoEmergencia>|HasMany<ContactoEmergencia, Participante>  $consulta
     * @param  array{q?: ?string, desde?: ?string, hasta?: ?string}  $filtros
     * @return Builder<ContactoEmergencia>|HasMany<ContactoEmergencia, Participante>
     */
    private function filtrar(Builder|HasMany $consulta, array $filtros, string $fecha): Builder|HasMany
    {
        // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
        return $consulta
            ->when(filled($filtros['q'] ?? null), function ($consulta) use ($filtros): void {
                $patron = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%';

                $consulta->where(fn ($grupo) => $grupo->where('nombre_contacto', 'like', $patron)
                    ->orWhere('parentesco', 'like', $patron)
                    ->orWhere('telefono', 'like', $patron));
            })
            ->when(filled($filtros['desde'] ?? null), fn ($consulta) => $consulta->whereDate($fecha, '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn ($consulta) => $consulta->whereDate($fecha, '<=', $filtros['hasta']));
    }
}
