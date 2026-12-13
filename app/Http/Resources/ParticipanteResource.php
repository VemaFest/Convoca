<?php

namespace App\Http\Resources;

use App\Models\Participante;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un participante, sin campos de auditoría. La edad se calcula (RF-M2-07).
 *
 * @mixin Participante
 */
class ParticipanteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_participante' => $this->id_participante,
            'id_organizacion' => $this->id_organizacion,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'identidad' => $this->identidad,
            'correo_electronico' => $this->correo_electronico,
            'telefono' => $this->telefono,
            'fecha_nacimiento' => $this->fecha_nacimiento?->format('Y-m-d'),
            'edad' => $this->edad(),
            'id_sexo' => $this->id_sexo,
            'sexo' => $this->sexo->nombre_sexo,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
