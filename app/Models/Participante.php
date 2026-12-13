<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Database\Factories\ParticipanteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Persona que se inscribe en los eventos de una organización (RF-M2-01). La misma persona puede existir en dos
 * organizaciones. No es un usuario del sistema, aunque puede tener uno vinculado.
 */
#[Fillable(['nombres', 'apellidos', 'identidad', 'correo_electronico', 'telefono', 'fecha_nacimiento', 'id_sexo'])]
class Participante extends ModelBase
{
    /** @use HasFactory<ParticipanteFactory> */
    use HasFactory, PerteneceAOrganizacion;

    protected $table = 'participantes';

    protected $primaryKey = 'id_participante';

    public function nombreCompleto(): string
    {
        return $this->nombres.' '.$this->apellidos;
    }

    /**
     * RF-M2-07: se calcula, no se guarda. Null sin fecha de nacimiento.
     */
    public function edad(): ?int
    {
        return $this->fecha_nacimiento === null ? null : (int) $this->fecha_nacimiento->age;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'id_sexo' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Organizacion, $this>
     */
    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'id_organizacion', 'id_organizacion')->withTrashed();
    }

    /**
     * @return BelongsTo<Sexo, $this>
     */
    public function sexo(): BelongsTo
    {
        return $this->belongsTo(Sexo::class, 'id_sexo', 'id_sexo')->withTrashed();
    }

    /**
     * @return HasOne<User, $this>
     */
    public function usuario(): HasOne
    {
        return $this->hasOne(User::class, 'id_participante', 'id_participante');
    }

    /**
     * @return HasMany<ContactoEmergencia, $this>
     */
    public function contactos(): HasMany
    {
        return $this->hasMany(ContactoEmergencia::class, 'id_participante', 'id_participante');
    }

    /**
     * Los eventos en los que está inscrito (RF-M2-06).
     *
     * @return HasMany<Inscripcion, $this>
     */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'id_participante', 'id_participante');
    }

    /**
     * Los comités en los que está (RF-M5-04).
     *
     * @return HasMany<ComiteMiembro, $this>
     */
    public function membresias(): HasMany
    {
        return $this->hasMany(ComiteMiembro::class, 'id_participante', 'id_participante');
    }
}
