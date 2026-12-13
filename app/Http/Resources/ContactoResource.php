<?php

namespace App\Http\Resources;

use App\Models\ContactoEmergencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un contacto de emergencia, sin campos de auditoría.
 *
 * @mixin ContactoEmergencia
 */
class ContactoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_contacto' => $this->id_contacto,
            'id_participante' => $this->id_participante,
            'nombre_contacto' => $this->nombre_contacto,
            'parentesco' => $this->parentesco,
            'telefono' => $this->telefono,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
