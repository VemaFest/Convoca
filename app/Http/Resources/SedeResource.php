<?php

namespace App\Http\Resources;

use App\Models\Sede;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de una sede. Solo los campos previstos: sin los de auditoría
 * (created_by, updated_by, deleted_by). Las coordenadas viajan como string, con seis decimales.
 *
 * @mixin Sede
 */
class SedeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_sede' => $this->id_sede,
            'id_organizacion' => $this->id_organizacion,
            'nombre_sede' => $this->nombre_sede,
            'direccion' => $this->direccion,
            'latitud' => $this->latitud,
            'longitud' => $this->longitud,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
