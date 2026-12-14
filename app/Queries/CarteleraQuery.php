<?php

namespace App\Queries;

use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\TipoEvento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * La cartelera pública (RF-M6-01), compartida por la web y la API. Solo eventos Abiertos (RF-M1-10); la
 * organización la pone el Global Scope, fijado desde el slug.
 *
 * Filtros: `q` (nombre) y `tipo`. Orden: cronológico, lo que viene primero arriba, con el id de desempate. Es al
 * revés que el listado del panel a propósito: quien mira una cartelera busca lo próximo.
 */
class CarteleraQuery
{
    /**
     * @param  array{q?: ?string, tipo?: ?string}  $filtros
     * @return LengthAwarePaginator<int, Evento>
     */
    public function paginar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        return $this->publicados()
            // filled(), no una prueba de verdad: buscar «0» tiene que filtrar. Los comodines se toman literales.
            ->when(filled($filtros['q'] ?? null), fn ($consulta) => $consulta->where(
                'nombre_evento', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filtros['q']).'%'
            ))
            ->when(filled($filtros['tipo'] ?? null), fn ($consulta) => $consulta->where('id_tipo_evento', $filtros['tipo']))
            ->with(['tipoEvento', 'sede'])
            ->orderBy('fecha_inicio')
            ->orderBy('id_evento')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Un evento publicado, con lo que muestra su página.
     *
     * @throws ModelNotFoundException si no está Abierto o es de otra organización
     */
    public function evento(int $id): Evento
    {
        return $this->publicados()->with(['tipoEvento', 'sede'])->findOrFail($id);
    }

    /**
     * Un evento que ya se publicó alguna vez, para el formulario: cerrado, finalizado o cancelado, quien tenga el
     * enlace ve que las inscripciones terminaron. Un Borrador nunca existió para el público.
     *
     * @throws ModelNotFoundException
     */
    public function eventoConocido(int $id): Evento
    {
        return Evento::query()->where('id_estado_evento', '!=', EstadoEvento::BORRADOR)->findOrFail($id);
    }

    /**
     * Las opciones del filtro: solo los tipos que hoy tienen algo publicado. El catálogo entero de la
     * organización es información interna (RF-M6-11).
     *
     * @return Collection<int, TipoEvento>
     */
    public function tipos(): Collection
    {
        return TipoEvento::query()->withTrashed()
            ->whereIn('id_tipo_evento', $this->publicados()->select('id_tipo_evento'))
            ->orderBy('nombre_tipo_evento')
            ->get();
    }

    /**
     * @return Builder<Evento>
     */
    private function publicados(): Builder
    {
        return Evento::query()->where('id_estado_evento', EstadoEvento::ABIERTO);
    }
}
