<?php

namespace App\Http\Resources;

use App\Models\ComiteMiembro;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un miembro de comité, sin campos de auditoría ni datos de contacto de la persona.
 * Necesita `participante` y `rol` cargados.
 *
 * @mixin ComiteMiembro
 */
class MiembroResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_miembro' => $this->id_miembro,
            'id_comite' => $this->id_comite,
            'id_participante' => $this->id_participante,
            'nombre' => $this->participante->nombreCompleto(),
            'id_rol_comite' => $this->id_rol_comite,
            'rol' => $this->rol->nombre_rol_comite,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
