<?php

namespace App\Services;

use App\Models\Organizacion;
use SensitiveParameter;

/**
 * Lo que deja el alta de una organización: ella y las credenciales de su primer administrador. La contraseña en claro
 * existe solo acá, mientras dura la petición: se muestra en la respuesta y no se guarda en ningún lado (RN-32).
 */
final readonly class OrganizacionCreada
{
    public function __construct(
        public Organizacion $organizacion,
        public string $usuario,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
