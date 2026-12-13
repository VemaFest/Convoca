<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\Participante;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de participantes, compartidas por la web y la API. RN-08: ni se crea ni se restaura uno que no quepa
 * en el plan.
 */
class ParticipanteService
{
    public function __construct(private readonly LimiteDelPlan $limite) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): Participante
    {
        return DB::transaction(function () use ($datos): Participante {
            $aviso = $this->limite->avisoDeParticipantes(bloquear: true);

            if ($aviso !== null) {
                throw ValidationException::withMessages(['plan' => $aviso]);
            }

            return Participante::create($datos);
        });
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(Participante $participante, array $datos): Participante
    {
        $participante->update($datos);

        return $participante;
    }

    public function eliminar(Participante $participante): void
    {
        $participante->delete();
    }

    public function restaurar(Participante $participante): Participante
    {
        DB::transaction(function () use ($participante): void {
            $aviso = $this->limite->avisoDeParticipantes(bloquear: true);

            if ($aviso !== null) {
                throw new ReglaDeNegocio("No se puede restaurar. {$aviso}");
            }

            $participante->restore();
        });

        return $participante;
    }
}
