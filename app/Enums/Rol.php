<?php

namespace App\Enums;

/**
 * Los cinco roles del sistema (ERS §2.3). Los nombres son los que guarda Spatie.
 */
enum Rol: string
{
    case Superadministrador = 'Superadministrador';
    case AdministradorOrganizacion = 'Administrador de organización';
    case Organizador = 'Organizador';
    case RegistroEntrada = 'Registro de entrada';
    case Participante = 'Participante';

    /**
     * Qué tan arriba está el rol. Nadie otorga un rol por encima del suyo.
     */
    public function nivel(): int
    {
        return match ($this) {
            self::Superadministrador => 4,
            self::AdministradorOrganizacion => 3,
            self::Organizador => 2,
            self::RegistroEntrada, self::Participante => 1,
        };
    }

    /**
     * Un rol administrativo es el que administra una organización: sin al menos
     * un usuario con él, nadie puede gestionar usuarios ni configuración.
     */
    public function esAdministrativo(): bool
    {
        return $this === self::AdministradorOrganizacion;
    }

    /**
     * Los roles que se asignan dentro de una organización.
     *
     * @return array<int, self>
     */
    public static function deOrganizacion(): array
    {
        return array_values(array_filter(self::cases(), fn (self $rol) => $rol !== self::Superadministrador));
    }
}
