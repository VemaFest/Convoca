<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnEvento;
use Database\Factories\ActividadEventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Una actividad de la agenda de un evento (RF-M1-11). `fecha_hora_inicio` y `fecha_hora_fin` son hora local del
 * evento.
 */
#[Fillable(['titulo', 'expositor', 'lugar', 'fecha_hora_inicio', 'fecha_hora_fin'])]
class ActividadEvento extends ModelBase
{
    /** @use HasFactory<ActividadEventoFactory> */
    use HasFactory, PerteneceAUnEvento;

    protected $table = 'actividades_evento';

    protected $primaryKey = 'id_actividad';

    /**
     * RF-M1-12: se advierte, no se impide. Necesita `evento` cargado.
     */
    public function fueraDelEvento(): bool
    {
        return $this->fecha_hora_inicio->lt($this->evento->fecha_inicio) || $this->fecha_hora_fin->gt($this->evento->fecha_fin);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_hora_inicio' => 'datetime',
            'fecha_hora_fin' => 'datetime',
        ];
    }
}
