<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sede de una organización: un lugar que varios eventos pueden reutilizar.
 *
 * Tiene `id_organizacion` propio, así que lleva el Global Scope de organización.
 * La organización NO es asignable en masa: la fija el trait al crear, a partir del
 * inquilino, nunca la petición.
 */
#[Fillable(['nombre_sede', 'direccion', 'latitud', 'longitud'])]
class Sede extends ModelBase
{
    use HasFactory, PerteneceAOrganizacion;

    protected $table = 'sedes';

    protected $primaryKey = 'id_sede';

    /**
     * @return BelongsTo<Organizacion, $this>
     */
    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'id_organizacion', 'id_organizacion')->withTrashed();
    }

    /**
     * Enlace a OpenStreetMap con un marcador (RF-M1-03), o null si la sede no tiene las dos coordenadas.
     * El mapa incrustado se decide en el módulo 6 (docs/plan-commits.md).
     */
    public function urlDelMapa(): ?string
    {
        if ($this->latitud === null || $this->longitud === null) {
            return null;
        }

        return "https://www.openstreetmap.org/?mlat={$this->latitud}&mlon={$this->longitud}#map=17/{$this->latitud}/{$this->longitud}";
    }

    /**
     * DECIMAL(9,6): Laravel las devuelve como string, sin error de redondeo.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitud' => 'decimal:6',
            'longitud' => 'decimal:6',
        ];
    }
}
