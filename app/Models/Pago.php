<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnaInscripcion;
use Database\Factories\PagoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un abono a una inscripción (RF-M3-14). Se filtra por la inscripción, y por ella por el evento.
 *
 * NO son asignables en masa la inscripción (sale de la relación) ni `comprobante_path` (lo asigna el servicio
 * después de guardar el archivo, CLAUDE.md §3.7).
 */
#[Fillable(['id_metodo_pago', 'monto', 'fecha_pago', 'referencia'])]
class Pago extends ModelBase
{
    /** @use HasFactory<PagoFactory> */
    use HasFactory, PerteneceAUnaInscripcion;

    protected $table = 'pagos';

    protected $primaryKey = 'id_pago';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['id_metodo_pago' => MetodoPago::EFECTIVO];

    /**
     * El dinero es string (`decimal:2`): la aritmética va en SQL (CLAUDE.md §3.7).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_metodo_pago' => 'integer',
            'monto' => 'decimal:2',
            'fecha_pago' => 'date',
        ];
    }

    /**
     * @return BelongsTo<MetodoPago, $this>
     */
    public function metodo(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'id_metodo_pago', 'id_metodo_pago')->withTrashed();
    }
}
