<?php

namespace App\Http\Resources;

use App\Models\Organizacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Representación pública de una organización. Solo los campos previstos: sin los
 * de auditoría (created_by, updated_by, deleted_by) ni la ruta interna del logo,
 * sino su URL. `estado` es el que se muestra (Activa, Inactiva, Plan por vencer,
 * Vencida), calculado en el servidor.
 *
 * @mixin Organizacion
 */
class OrganizacionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_organizacion' => $this->id_organizacion,
            'nombre_organizacion' => $this->nombre_organizacion,
            'slug' => $this->slug,
            'correo_contacto' => $this->correo_contacto,
            'telefono' => $this->telefono,
            'logo_url' => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null,
            'id_plan' => $this->id_plan,
            'plan' => $this->plan->nombre_plan,
            'id_modalidad' => $this->id_modalidad,
            'modalidad' => $this->modalidad->nombre_modalidad,
            'activa' => $this->activa,
            'estado' => $this->estado(),
            'fecha_vencimiento' => $this->fecha_vencimiento?->toDateString(),
            // Solo en el listado, que es donde se cuentan (RF-M0-06).
            $this->mergeWhen(isset($this->resource->eventos_count), fn () => [
                'eventos' => $this->eventos_count,
                'participantes' => $this->participantes_count,
                'limites_superados' => $this->limitesSuperados(),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
