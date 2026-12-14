<?php

namespace App\Services;

use App\Models\Participante;
use Illuminate\Database\Eloquent\Builder;

/**
 * Encuentra, dentro de la organización, a quién corresponden una identidad y un correo (RF-M6-04). Cuenta también
 * la papelera, porque los `UNIQUE` de la base la cuentan.
 *
 * La identidad se compara sin guiones ni espacios, para que «0801-1990-12345» y «0801199012345» no terminen siendo
 * dos personas.
 */
class ParticipanteBuscadorService
{
    public function porIdentidad(?string $identidad): ?Participante
    {
        $limpia = str_replace(['-', ' '], '', (string) $identidad);

        if ($limpia === '') {
            return null;
        }

        return $this->consulta()->whereRaw("REPLACE(REPLACE(identidad, '-', ''), ' ', '') = ?", [$limpia])
            ->orderBy('id_participante')->first();
    }

    public function porCorreo(?string $correo): ?Participante
    {
        return blank($correo) ? null : $this->consulta()->where('correo_electronico', $correo)->first();
    }

    /**
     * @return Builder<Participante>
     */
    private function consulta(): Builder
    {
        return Participante::withTrashed();
    }
}
