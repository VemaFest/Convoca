<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * @return HasMany<Evento, $this>
     */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'id_sede', 'id_sede');
    }

    /**
     * Enlace a OpenStreetMap con un marcador (RF-M1-03), o null si la sede no tiene las dos coordenadas.
     */
    public function urlDelMapa(): ?string
    {
        if ($this->latitud === null || $this->longitud === null) {
            return null;
        }

        return "https://www.openstreetmap.org/?mlat={$this->latitud}&mlon={$this->longitud}#map=17/{$this->latitud}/{$this->longitud}";
    }

    /**
     * La misma ubicación para un iframe: unos 500 m a cada lado del marcador. Null sin las dos coordenadas. Acá sí
     * se usan floats: es un encuadre, no un dato que se guarde.
     */
    public function urlDelMapaIncrustado(): ?string
    {
        if ($this->latitud === null || $this->longitud === null) {
            return null;
        }

        $latitud = (float) $this->latitud;
        $longitud = (float) $this->longitud;
        $recuadro = implode(',', array_map(
            fn (float $grado) => number_format($grado, 6, '.', ''),
            [$longitud - 0.005, $latitud - 0.003, $longitud + 0.005, $latitud + 0.003],
        ));

        return 'https://www.openstreetmap.org/export/embed.html?'.http_build_query([
            'bbox' => $recuadro, 'layer' => 'mapnik', 'marker' => "{$this->latitud},{$this->longitud}",
        ]);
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
