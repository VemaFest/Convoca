<?php

namespace App\Services;

use App\Enums\ResultadoEntrada;
use App\Models\AsistenciaEvento;
use App\Models\Inscripcion;

/**
 * El resultado de una lectura, para que la web y la API lo cuenten igual.
 */
final readonly class Entrada
{
    public function __construct(
        public ResultadoEntrada $resultado,
        public ?Inscripcion $inscripcion = null,
        public ?AsistenciaEvento $asistencia = null,
        public ?string $mensaje = null,
        public ?string $aviso = null,
    ) {}
}
