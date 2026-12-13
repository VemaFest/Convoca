<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una inscripción Confirmada vista desde la puerta: quién es y si entró. Sin montos y sin el código del gafete (RN-45).
 */
class AsistenciaResource extends JsonResource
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
            'identidad' => $this->participante->identidad,
            'asistencia' => $this->asistencia === null ? 'Ausente' : 'Presente',
            'id_asistencia' => $this->asistencia?->getKey(),
            'fecha_hora_entrada' => $this->asistencia?->fecha_hora_entrada->toIso8601String(),
            'registrador' => $this->asistencia?->registrador?->name,
        ];
    }
}
