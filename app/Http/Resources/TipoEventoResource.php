<?php

namespace App\Http\Resources;

use App\Models\TipoEvento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un tipo de evento. Solo los campos previstos: sin los de auditoría
 * (created_by, updated_by, deleted_by).
 *
 * @mixin TipoEvento
 */
class TipoEventoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_tipo_evento' => $this->id_tipo_evento,
            'id_organizacion' => $this->id_organizacion,
            'nombre_tipo_evento' => $this->nombre_tipo_evento,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
