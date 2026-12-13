<?php

namespace App\Http\Resources;

use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Lo que ve quien tiene el enlace de consulta (RF-M6-10): la inscripción y su saldo, **ningún dato de la persona**.
 * Viene de `ConsultaInscripcionQuery`, que trae lo pagado y el saldo de la vista.
 *
 * @mixin Inscripcion
 */
class PublicoInscripcionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'codigo' => $this->codigo_qr,
            'enlace' => route('portal.consulta', [$request->attributes->get('organizacion')->slug, $this->codigo_qr]),
            'evento' => $this->evento->nombre_evento,
            'fecha_inicio' => $this->evento->fecha_inicio->format('Y-m-d H:i'),
            'estado_evento' => $this->evento->estado->nombre_estado_evento,
            'estado' => $this->estado->nombre_estado_inscripcion,
            'monto' => $this->monto,
            'total_pagado' => number_format((float) $this->total_pagado, 2, '.', ''),
            'saldo' => number_format((float) $this->saldo, 2, '.', ''),
            'estado_pago' => $this->estado_pago,
        ];
    }
}
