<?php

namespace App\Queries;

use App\Models\EstadoEvento;
use App\Models\Evento;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Los eventos en los que se puede registrar entrada (`Evento::admiteRegistroDeEntrada()`), de la organización.
 */
class RegistroEntradaQuery
{
    public const ESTADOS = [EstadoEvento::ABIERTO, EstadoEvento::CERRADO];

    /**
     * @param  array{q?: ?string, estado?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Evento>
     */
    public function eventos(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return Evento::query()
            ->whereIn('id_estado_evento', self::ESTADOS)
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
            ->when(filled($filtros['q'] ?? null), fn ($consulta) => $consulta->where('nombre_evento', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%'))
            ->when(filled($filtros['estado'] ?? null), fn ($consulta) => $consulta->where('id_estado_evento', (int) $filtros['estado']))
            ->with('estado')
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id_evento')
            ->paginate($porPagina)
            ->withQueryString();
    }
}
