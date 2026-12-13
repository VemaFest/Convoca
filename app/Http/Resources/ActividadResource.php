<?php

namespace App\Http\Resources;

use App\Models\ActividadEvento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de una actividad, sin campos de auditoría. Las fechas son hora local del evento, en el
 * formato en que se envían. Necesita `evento` cargado.
 *
 * @mixin ActividadEvento
 */
class ActividadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_actividad' => $this->id_actividad,
            'id_evento' => $this->id_evento,
            'titulo' => $this->titulo,
            'expositor' => $this->expositor,
            'lugar' => $this->lugar,
            'fecha_hora_inicio' => $this->fecha_hora_inicio->format('Y-m-d H:i'),
            'fecha_hora_fin' => $this->fecha_hora_fin->format('Y-m-d H:i'),
            'fuera_del_evento' => $this->fueraDelEvento(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
