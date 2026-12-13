<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Una inscripción vista desde el participante: la misma representación, más el evento. */
class HistorialResource extends InscripcionResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'evento' => $this->evento->nombre_evento,
            'fecha_inicio' => $this->evento->fecha_inicio->format('Y-m-d H:i'),
        ];
    }
}
