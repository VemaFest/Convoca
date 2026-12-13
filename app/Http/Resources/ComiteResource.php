<?php

namespace App\Http\Resources;

use App\Models\ComiteEvento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un comité, sin campos de auditoría.
 *
 * @mixin ComiteEvento
 */
class ComiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_comite' => $this->id_comite,
            'id_evento' => $this->id_evento,
            'nombre_comite' => $this->nombre_comite,
            'descripcion' => $this->descripcion,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
