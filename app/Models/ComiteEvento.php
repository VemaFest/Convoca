<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnEvento;
use Database\Factories\ComiteEventoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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
}
