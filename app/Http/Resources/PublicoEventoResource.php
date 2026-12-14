<?php

namespace App\Http\Resources;

use App\Models\Evento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Un evento como lo ve el público (RF-M6-11): nada de ids internos fuera del suyo, ni auditoría, ni estado. No se
 * reutiliza `EventoResource`, que es el del panel. Necesita `tipoEvento` y `sede` cargados; el detalle agrega
 * `cupos_disponibles` y `agenda` con `additional()`.
 *
 * @mixin Evento
 */
class PublicoEventoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_evento' => $this->id_evento,
            'nombre_evento' => $this->nombre_evento,
            'descripcion' => $this->descripcion,
            'tipo' => $this->tipoEvento->nombre_tipo_evento,
            'fecha_inicio' => $this->fecha_inicio->format('Y-m-d H:i'),
            'fecha_fin' => $this->fecha_fin->format('Y-m-d H:i'),
            'costo' => $this->costo,
            'sede' => $this->sede === null ? null : [
                'nombre' => $this->sede->nombre_sede,
                'direccion' => $this->sede->direccion,
                'latitud' => $this->sede->latitud,
                'longitud' => $this->sede->longitud,
            ],
            'logo_url' => $this->logo_path ? url(Storage::disk('public')->url($this->logo_path)) : null,
        ];
    }
}
