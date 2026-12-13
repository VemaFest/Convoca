<?php

namespace App\Http\Resources;

use App\Models\ComiteEvento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * El avance de un comité (RF-M5-10). Necesita los conteos de ComiteAvanceService.
 *
 * @mixin ComiteEvento
 */
class AvanceComiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_comite' => $this->id_comite,
            'comite' => $this->nombre_comite,
            'total' => (int) $this->total,
            'completadas' => (int) $this->completadas,
            'pendientes' => (int) $this->pendientes,
            'vencidas' => (int) $this->vencidas,
        ];
    }
}
