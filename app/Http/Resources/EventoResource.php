<?php

namespace App\Http\Resources;

use App\Models\Evento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Representación pública de un evento, sin los campos de auditoría ni la ruta interna del logo.
 *
 * `fecha_inicio` y `fecha_fin` son hora local del evento, en el mismo formato en que se envían («AAAA-MM-DD HH:MM»).
 * El costo viaja como string con dos decimales.
 *
 * @mixin Evento
 */
class EventoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_evento' => $this->id_evento,
            'id_organizacion' => $this->id_organizacion,
            'id_tipo_evento' => $this->id_tipo_evento,
            'tipo' => $this->tipoEvento->nombre_tipo_evento,
            'tipo_eliminado' => $this->tipoEvento->trashed(),
            'id_sede' => $this->id_sede,
            'sede' => $this->sede?->nombre_sede,
            'sede_eliminada' => (bool) $this->sede?->trashed(),
            'id_estado_evento' => $this->id_estado_evento,
            'estado' => $this->estado->nombre_estado_evento,
            'nombre_evento' => $this->nombre_evento,
            'descripcion' => $this->descripcion,
            'fecha_inicio' => $this->fecha_inicio->format('Y-m-d H:i'),
            'fecha_fin' => $this->fecha_fin->format('Y-m-d H:i'),
            'cupo' => $this->cupo,
            'costo' => $this->costo,
            'logo_url' => $this->logo_path ? url(Storage::disk('public')->url($this->logo_path)) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
