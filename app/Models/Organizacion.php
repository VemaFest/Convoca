<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Organización: el inquilino de la plataforma. No pertenece a otra
 * organización y no lleva Global Scope: quién ve cuál lo decide la policy (el
 * Superadministrador todas, el Administrador de organización solo la suya).
 *
 * El par (id_plan, id_modalidad) tiene que existir como tarifa (RN-09).
 */
#[Fillable([
    'nombre_organizacion', 'slug', 'correo_contacto', 'telefono', 'logo_path',
    'id_plan', 'id_modalidad', 'activa', 'fecha_vencimiento',
])]
class Organizacion extends ModelBase
{
    use HasFactory;

    protected $table = 'organizaciones';

    protected $primaryKey = 'id_organizacion';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'fecha_vencimiento' => 'date',
        ];
    }
}
