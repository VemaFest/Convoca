<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Evento de una organización. Tiene `id_organizacion` propio, así que lleva el Global Scope.
 *
 * NO son asignables en masa: la organización (la fija el trait desde el inquilino), el estado (todo evento
 * nace en Borrador y solo lo cambia la máquina de estados, RF-M1-08) ni `logo_path` (lo asigna el servicio
 * después de guardar el archivo, CLAUDE.md §3.7).
 */
#[Fillable(['id_tipo_evento', 'id_sede', 'nombre_evento', 'descripcion', 'fecha_inicio', 'fecha_fin', 'cupo', 'costo'])]
class Evento extends ModelBase
{
    use HasFactory, PerteneceAOrganizacion;

    protected $table = 'eventos';

    protected $primaryKey = 'id_evento';

    /**
     * Los mismos valores por omisión de la base, para que un modelo recién creado los tenga sin releerlo.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'id_estado_evento' => EstadoEvento::BORRADOR,
        'costo' => 0,
    ];

    /**
     * @return BelongsTo<Organizacion, $this>
     */
    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'id_organizacion', 'id_organizacion')->withTrashed();
    }

    /**
     * Con `withTrashed()`: un evento de la papelera sigue mostrando su tipo y su sede aunque se borraran después.
     *
     * @return BelongsTo<TipoEvento, $this>
     */
    public function tipoEvento(): BelongsTo
    {
        return $this->belongsTo(TipoEvento::class, 'id_tipo_evento', 'id_tipo_evento')->withTrashed();
    }

    /**
     * @return BelongsTo<Sede, $this>
     */
    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'id_sede', 'id_sede')->withTrashed();
    }

    /**
     * @return BelongsTo<EstadoEvento, $this>
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoEvento::class, 'id_estado_evento', 'id_estado_evento')->withTrashed();
    }

    /**
     * Finalizado y Cancelado son terminales y de solo lectura (RN-35): se ven y se pueden borrar, no editar.
     */
    public function esSoloLectura(): bool
    {
        return in_array($this->id_estado_evento, EstadoEvento::TERMINALES, true);
    }

    /** RN-16: solo un evento Abierto recibe inscripciones. */
    public function admiteInscripciones(): bool
    {
        return $this->id_estado_evento === EstadoEvento::ABIERTO;
    }

    /** RN-41: en Abierto y Cerrado sus inscripciones todavía cambian; en Finalizado y Cancelado, no. */
    public function admiteRegistroDeEntrada(): bool
    {
        return in_array($this->id_estado_evento, [EstadoEvento::ABIERTO, EstadoEvento::CERRADO], true);
    }

    public function permiteCambiarInscripciones(): bool
    {
        return in_array($this->id_estado_evento, [EstadoEvento::ABIERTO, EstadoEvento::CERRADO], true);
    }

    /**
     * El costo como se muestra: cero es un evento gratuito (RF-M1-06), no un dato que falte.
     */
    public function costoParaMostrar(): string
    {
        return $this->costo === '0.00' ? 'Gratuito' : 'L '.number_format((float) $this->costo, 2);
    }

    /**
     * El dinero es string (`decimal:2`), sin error de redondeo.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'id_estado_evento' => 'integer',
            'cupo' => 'integer',
            'costo' => 'decimal:2',
        ];
    }

    /**
     * La agenda (RF-M1-11).
     *
     * @return HasMany<ActividadEvento, $this>
     */
    public function actividades(): HasMany
    {
        return $this->hasMany(ActividadEvento::class, 'id_evento', 'id_evento');
    }

    /**
     * El equipo de trabajo del evento (RF-M5-01).
     *
     * @return HasMany<ComiteEvento, $this>
     */
    public function comites(): HasMany
    {
        return $this->hasMany(ComiteEvento::class, 'id_evento', 'id_evento');
    }

    /**
     * El binding anidado de `{actividad}` busca en `actividades`: el plural en inglés daría «actividads».
     */
    protected function childRouteBindingRelationshipName($childType): string
    {
        return $childType === 'actividad' ? 'actividades' : parent::childRouteBindingRelationshipName($childType);
    }

    /**
     * Los inscritos en el evento (RF-M3-01).
     *
     * @return HasMany<Inscripcion, $this>
     */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'id_evento', 'id_evento');
    }
}
