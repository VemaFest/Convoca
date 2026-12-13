<?php

namespace App\Services;

use App\Models\Inscripcion;

/**
 * El registro de entrada (módulo 4), compartido por la web y la API.
 */
class AsistenciaService
{
    /**
     * La inscripción de ese código. El scope la limita a la organización: el de otra es como uno que no existe
     * (RF-M4-07, RN-02).
     */
    public function buscar(string $codigo): ?Inscripcion
    {
        return Inscripcion::query()->where('codigo_qr', $codigo)->first();
    }
}
