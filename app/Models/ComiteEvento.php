<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnEvento;
use Database\Factories\ComiteEventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un comité de un evento (RF-M5-01): su equipo de trabajo.
 */
#[Fillable(['nombre_comite', 'descripcion'])]
class ComiteEvento extends ModelBase
{
    /** @use HasFactory<ComiteEventoFactory> */
    use HasFactory, PerteneceAUnEvento;

    protected $table = 'comites_evento';

    protected $primaryKey = 'id_comite';

    /**
     * @return HasMany<TareaComite, $this>
     */
    public function tareas(): HasMany
    {
        return $this->hasMany(TareaComite::class, 'id_comite', 'id_comite');
    }

    /**
     * El equipo del comité (RF-M5-02).
     *
     * @return HasMany<ComiteMiembro, $this>
     */
    public function miembros(): HasMany
    {
        return $this->hasMany(ComiteMiembro::class, 'id_comite', 'id_comite');
    }
}
