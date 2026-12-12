<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'id_plan', 'id_plan');
    }

    /**
     * @return BelongsTo<ModalidadCobro, $this>
     */
    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(ModalidadCobro::class, 'id_modalidad', 'id_modalidad');
    }

    /**
     * La tarifa que respalda a la organización: la fila de plan_tarifas con su
     * mismo par (id_plan, id_modalidad). Eloquent no tiene relaciones de llave
     * compuesta, así que es una consulta y no una relación: no se puede cargar
     * por adelantado con with(). Incluye la tarifa si está en la papelera.
     */
    public function tarifa(): ?PlanTarifa
    {
        return PlanTarifa::withTrashed()
            ->where('id_plan', $this->id_plan)
            ->where('id_modalidad', $this->id_modalidad)
            ->first();
    }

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
