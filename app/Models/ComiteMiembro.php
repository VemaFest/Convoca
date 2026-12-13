<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnComite;
use Database\Factories\ComiteMiembroFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Una persona en el equipo de un comité (RF-M5-02), con su rol en él. El comité sale de la relación y el
 * participante lo pone el servicio: ninguno es asignable en masa.
 */
#[Fillable(['id_rol_comite'])]
class ComiteMiembro extends ModelBase
{
    /** @use HasFactory<ComiteMiembroFactory> */
    use HasFactory, PerteneceAUnComite;

    protected $table = 'comite_miembros';

    protected $primaryKey = 'id_miembro';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id_rol_comite' => RolComite::MIEMBRO,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['id_rol_comite' => 'integer'];
    }
}
