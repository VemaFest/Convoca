<?php

namespace App\Jobs;

use App\Models\Inscripcion;
use App\Services\EnviarGafeteService;
use App\Support\Inquilino;
use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

/** Corre en el mismo proceso, ya respondida la petición: no necesita un trabajador de cola. */
class EnviarGafete
{
    use Dispatchable;

    public function __construct(private int $idOrganizacion, private int $idInscripcion) {}

    public function handle(EnviarGafeteService $envio): void
    {
        Inquilino::como($this->idOrganizacion, function () use ($envio): void {
            // Se relee: si la confirmación se deshizo o ya se canceló, no sale nada.
            $inscripcion = Inscripcion::find($this->idInscripcion);

            try {
                if ($inscripcion !== null && $envio->puedeEnviar($inscripcion)) {
                    $envio->enviar($inscripcion);
                }
            } catch (Throwable $error) {
                report($error);
            }
        });
    }
}
