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
     * Los roles que se asignan dentro de una organización.
     *
     * @return array<int, self>
     */
    public static function deOrganizacion(): array
    {
        return array_values(array_filter(self::cases(), fn (self $rol) => $rol !== self::Superadministrador));
    }
}
