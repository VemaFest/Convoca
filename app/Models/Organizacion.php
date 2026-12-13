<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Organización: el inquilino de la plataforma. No pertenece a otra
 * organización y no lleva Global Scope: quién ve cuál lo decide la policy (el
 * Superadministrador todas, el Administrador de organización solo la suya).
 *
 * El par (id_plan, id_modalidad) tiene que existir como tarifa (RN-09).
 *
 * `logo_path` no es asignable en masa: ninguna ruta de archivo lo es. El servicio
 * la asigna directamente, después de guardar el archivo.
 */
#[Fillable([
    'nombre_organizacion', 'slug', 'correo_contacto', 'telefono',
    'id_plan', 'id_modalidad', 'activa', 'fecha_vencimiento',
])]
class Organizacion extends ModelBase
{
    use HasFactory;

    protected $table = 'organizaciones';

    protected $primaryKey = 'id_organizacion';

    /**
     * Incluye el plan aunque esté en la papelera: una organización en la papelera
     * puede apuntar a un plan que se borró después, y no debe quedar sin plan.
     *
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'id_plan', 'id_plan')->withTrashed();
    }

    /**
     * @return BelongsTo<ModalidadCobro, $this>
     */
    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(ModalidadCobro::class, 'id_modalidad', 'id_modalidad')->withTrashed();
    }

    /**
     * Las sedes de la organización. El Global Scope de `Sede` sigue puesto: solo
     * devuelve filas si el inquilino es esta misma organización.
     *
     * @return HasMany<Sede, $this>
     */
    public function sedes(): HasMany
    {
        return $this->hasMany(Sede::class, 'id_organizacion', 'id_organizacion');
    }

    /**
     * @return HasMany<Evento, $this>
     */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'id_organizacion', 'id_organizacion');
    }

    /**
     * Estado que se muestra de la organización. Orden de prioridad: una
     * organización desactivada se ve Inactiva aunque también esté vencida (es
     * la decisión manual, y la que explica por qué no entra); después Vencida
     * (la fecha ya pasó; vence al terminar ese día), Plan por vencer (faltan
     * hasta los días del umbral de su modalidad) y Activa.
     */
    public function estado(): string
    {
        if (! $this->activa) {
            return 'Inactiva';
        }

        if ($this->fecha_vencimiento === null) {
            return 'Activa';
        }

        $dias = now()->startOfDay()->diffInDays($this->fecha_vencimiento->copy()->startOfDay(), false);

        if ($dias < 0) {
            return 'Vencida';
        }

        $umbral = config('convoca.dias_por_vencer.'.$this->id_modalidad);

        return $umbral !== null && $dias <= $umbral ? 'Plan por vencer' : 'Activa';
    }

    /**
     * RF-MT-06: Inactiva y Vencida niegan el acceso a los usuarios de la organización; Activa y
     * Plan por vencer lo permiten. Es la misma `estado()` que muestra el badge del listado: una
     * sola implementación, para que el badge no diga «Plan por vencer» mientras la puerta ya está cerrada.
     */
    public function permiteAcceso(): bool
    {
        return in_array($this->estado(), ['Activa', 'Plan por vencer'], true);
    }

    /**
     * Por qué se niega el acceso, o null si se permite.
     */
    public function motivoDeNegacion(): ?string
    {
        if ($this->trashed()) {
            return 'Tu organización ya no está disponible. Consultá con el administrador de la plataforma.';
        }

        return match ($this->estado()) {
            'Inactiva' => 'Tu organización está suspendida. Pedile al administrador de la plataforma que la active.',
            'Vencida' => 'El plan de tu organización venció el '.$this->fecha_vencimiento->format('d/m/Y').'. Pedí que lo renueven.',
            default => null,
        };
    }

    /** Tono del badge del estado, de config/convoca.php. */
    public function tonoEstado(): string
    {
        return config('convoca.tonos.estado_organizacion.'.$this->estado(), 'neutral');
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

    /**
     * @return HasMany<Participante, $this>
     */
    public function participantes(): HasMany
    {
        return $this->hasMany(Participante::class, 'id_organizacion', 'id_organizacion');
    }

    /**
     * Qué límites del plan supera (RF-M0-06). Estar justo en el límite no es superarlo, y null es sin límite.
     * Necesita `plan` y los conteos de eventos y participantes cargados.
     *
     * @return list<string> «eventos», «participantes», ambos o ninguno
     */
    public function limitesSuperados(): array
    {
        return array_values(array_filter([
            $this->plan->max_eventos !== null && $this->eventos_count > $this->plan->max_eventos ? 'eventos' : null,
            $this->plan->max_participantes !== null && $this->participantes_count > $this->plan->max_participantes ? 'participantes' : null,
        ]));
    }
}
