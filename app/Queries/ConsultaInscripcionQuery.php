<?php

namespace App\Queries;

use App\Models\Inscripcion;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * La inscripción detrás de un enlace de consulta (RF-M6-10), compartida por la web y la API. El código es la
 * credencial (RN-45); la organización la sigue poniendo el slug: un código de otra no se encuentra.
 *
 * Lo pagado, el saldo y el estado de pago salen de la vista (CLAUDE.md §3.2).
 */
class ConsultaInscripcionQuery
{
    /**
     * @throws ModelNotFoundException si no existe, está en la papelera o es de otra organización
     */
    public function porCodigo(string $codigo): Inscripcion
    {
        return Inscripcion::query()
            ->join('vista_inscripciones_saldo as v', 'v.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->select('inscripciones.*', 'v.total_pagado', 'v.saldo', 'v.estado_pago')
            ->where('inscripciones.codigo_qr', $codigo)
            ->with(['evento.sede', 'evento.estado', 'estado'])
            ->firstOrFail();
    }
}
