<?php

namespace App\Queries;

use App\Models\Inscripcion;
use Illuminate\Database\Eloquent\Builder;

/**
 * Las consultas de inscripciones. El total pagado, el saldo y el estado de pago salen de
 * `vista_inscripciones_saldo` (CLAUDE.md §3.2), unida a una consulta del modelo para que el filtro de organización
 * se aplique.
 */
class InscripcionQuery
{
    /**
     * La inscripción con `total_pagado`, `saldo` y `estado_pago`.
     */
    public function conSaldo(Inscripcion $inscripcion): Inscripcion
    {
        return $this->unirSaldo(Inscripcion::query())->whereKey($inscripcion->getKey())->firstOrFail();
    }

    /**
     * @param  Builder<Inscripcion>  $consulta
     * @return Builder<Inscripcion>
     */
    private function unirSaldo(Builder $consulta): Builder
    {
        return $consulta->join('vista_inscripciones_saldo as v', 'v.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->select('inscripciones.*', 'v.total_pagado', 'v.saldo', 'v.estado_pago');
    }
}
