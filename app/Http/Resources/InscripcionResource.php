<?php

namespace App\Http\Resources;

use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de una inscripción, sin campos de auditoría ni el token del gafete (módulo 7). El total
 * pagado, el saldo y el estado de pago vienen de la vista; en la papelera no van.
 *
 * @mixin Inscripcion
 */
class InscripcionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_inscripcion' => $this->id_inscripcion,
            'id_evento' => $this->id_evento,
            'id_participante' => $this->id_participante,
            'participante' => $this->participante->nombreCompleto(),
            'fecha_inscripcion' => $this->fecha_inscripcion->format('Y-m-d'),
            'id_estado_inscripcion' => $this->id_estado_inscripcion,
            'estado' => $this->estado->nombre_estado_inscripcion,
            'monto' => $this->monto,
            'total_pagado' => $this->whenHas('total_pagado'),
            'saldo' => $this->whenHas('saldo'),
            'estado_pago' => $this->whenHas('estado_pago'),
            'observaciones' => $this->observaciones,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
