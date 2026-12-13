<?php

namespace App\Http\Resources;

use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación pública de un pago, sin campos de auditoría ni la ruta del archivo: el comprobante se pide por su
 * endpoint, que autoriza (RNF-12).
 *
 * @mixin Pago
 */
class PagoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_pago' => $this->id_pago,
            'id_inscripcion' => $this->id_inscripcion,
            'monto' => $this->monto,
            'fecha_pago' => $this->fecha_pago->format('Y-m-d'),
            'id_metodo_pago' => $this->id_metodo_pago,
            'metodo' => $this->metodo->nombre_metodo_pago,
            'referencia' => $this->referencia,
            'comprobante_url' => $this->comprobante_path === null ? null : route('api.pagos.comprobante', $this->id_pago),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
