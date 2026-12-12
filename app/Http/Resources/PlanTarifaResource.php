<?php

namespace App\Http\Resources;

use App\Models\PlanTarifa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de una tarifa. El precio viaja como texto decimal
 * («0.00»), que es lo correcto para dinero, o null cuando está por definir
 * (null no es lo mismo que «0.00»). Sin campos de auditoría.
 *
 * @mixin PlanTarifa
 */
class PlanTarifaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_tarifa' => $this->id_tarifa,
            'id_plan' => $this->id_plan,
            'id_modalidad' => $this->id_modalidad,
            'modalidad' => $this->modalidad->nombre_modalidad,
            'precio' => $this->precio,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
