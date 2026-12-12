<?php

namespace App\Http\Resources;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un plan. Solo los campos previstos: sin los de
 * auditoría (created_by, updated_by, deleted_by).
 *
 * @mixin Plan
 */
class PlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_plan' => $this->id_plan,
            'nombre_plan' => $this->nombre_plan,
            'max_eventos' => $this->max_eventos,
            'max_participantes' => $this->max_participantes,
            'incluye_gafetes' => $this->incluye_gafetes,
            'incluye_informes' => $this->incluye_informes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
