<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'username', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * Un usuario sin organización (`id_organizacion` nulo) es Superadministrador (RN-11).
     * La columna no es asignable en masa: la organización de un usuario la fija
     * el servicio de usuarios, nunca la petición.
     */
    public function esSuperadministrador(): bool
    {
        return $this->getAttribute('id_organizacion') === null;
    }

    /**
     * RN-33: nunca cambió su contraseña él mismo (nula al crearlo y tras un restablecimiento). La columna no es
     * asignable en masa: la escriben solo los servicios.
     */
    public function debeCambiarPassword(): bool
    {
        return $this->getAttribute('password_changed_at') === null;
    }

    /**
     * Por qué se le niega el acceso a este usuario por el estado de su organización
     * (RF-MT-06), o null si puede entrar. El Superadministrador no pertenece a ninguna.
     */
    public function motivoDeNegacionPorOrganizacion(): ?string
    {
        return $this->organizacion?->motivoDeNegacion();
    }

    /**
     * @return BelongsTo<Organizacion, $this>
     */
    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'id_organizacion', 'id_organizacion')->withTrashed();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_changed_at' => 'datetime',
        ];
    }

    /**
     * El participante que este usuario es, si es alguno (RF-M0-08). `id_participante` no es asignable en masa: lo
     * pone el servicio tras validar que es de la misma organización (RN-10).
     *
     * @return BelongsTo<Participante, $this>
     */
    public function participante(): BelongsTo
    {
        return $this->belongsTo(Participante::class, 'id_participante', 'id_participante')->withTrashed();
    }
}
