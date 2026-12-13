<?php

namespace App\Http\Resources;

use App\Models\TareaComite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de una tarea, sin campos de auditoría. Necesita `comite`, `estado` y
 * `responsable.participante` cargados.
 *
 * @mixin TareaComite
 */
class TareaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_tarea' => $this->id_tarea,
            'id_comite' => $this->id_comite,
            'comite' => $this->comite->nombre_comite,
            'id_evento' => $this->comite->id_evento,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'fecha_limite' => $this->fecha_limite?->format('Y-m-d'),
            'id_estado_tarea' => $this->id_estado_tarea,
            'estado' => $this->estado->nombre_estado_tarea,
            'vencida' => $this->estaVencida(),
            'id_miembro' => $this->id_miembro,
            'responsable' => $this->responsable?->participante->nombreCompleto(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
