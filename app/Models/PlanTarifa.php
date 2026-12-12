<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Precio de un plan en una modalidad de cobro. Catálogo global: no pertenece a
 * ninguna organización y solo lo administra el Superadministrador. Un precio
 * nulo significa «por definir», no gratis: gratis es 0.
 */
#[Fillable(['id_plan', 'id_modalidad', 'precio'])]
class PlanTarifa extends ModelBase
{
    use HasFactory;

    protected $table = 'plan_tarifas';

    protected $primaryKey = 'id_tarifa';

    /**
     * Precio para mostrar («L 1,250.50»), o null si está por definir. Solo da
     * formato al texto decimal: no hace aritmética de dinero.
     */
    public function precioParaMostrar(): ?string
    {
        return $this->precio === null ? null : 'L '.number_format((float) $this->precio, 2);
    }

    /**
     * El valor con que el formulario de organizaciones codifica el par:
     * «{id_plan}-{id_modalidad}». Una sola cadena para un solo selector.
     */
    public function valorDelPar(): string
    {
        return $this->id_plan.'-'.$this->id_modalidad;
    }

    /**
     * Cómo se lee en el selector: «Estándar · Mensual — L 500.00», o «por definir»
     * cuando el precio es nulo. Cuando el plan y la modalidad se llaman igual
     * («Gratuito · Gratuito») se lee el nombre a secas, y sin precio si es cero.
     * Necesita `plan` y `modalidad` cargados. Solo da formato: no hace aritmética.
     */
    public function etiqueta(): string
    {
        $mismoNombre = $this->plan->nombre_plan === $this->modalidad->nombre_modalidad;
        $nombre = $mismoNombre ? $this->plan->nombre_plan : $this->plan->nombre_plan.' · '.$this->modalidad->nombre_modalidad;

        if ($this->precio === null) {
            return $nombre.' — por definir';
        }

        return $this->precio === '0.00' ? $nombre : $nombre.' — '.$this->precioParaMostrar();
    }

    /**
     * Organizaciones que están usando esta tarifa: las que tienen su mismo par
     * (id_plan, id_modalidad). Eloquent no tiene relaciones de llave compuesta,
     * así que es una consulta y no una relación: no se puede cargar con with().
     *
     * @return Builder<Organizacion>
     */
    public function organizacionesQueLaUsan(): Builder
    {
        return Organizacion::query()
            ->where('id_plan', $this->id_plan)
            ->where('id_modalidad', $this->id_modalidad);
    }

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
     * `decimal:2` devuelve un string ("0.00"), no un float: es lo correcto para dinero.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
        ];
    }
}
