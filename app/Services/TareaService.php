<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\TareaComite;
use App\Support\Bloqueo;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de las tareas, compartidas por la web y la API. Todas pasan por `ComiteService::enComiteEditable()`,
 * bajo el mismo bloqueo que toma quien quita a un miembro: el responsable que se comprueba sigue siéndolo al
 * guardar.
 */
class TareaService
{
    public function __construct(private readonly ComiteService $comites) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(ComiteEvento $comite, array $datos, ?int $idMiembro): TareaComite
    {
        return $this->comites->enComiteEditable($comite, function () use ($comite, $datos, $idMiembro): TareaComite {
            $tarea = $comite->tareas()->make($datos);
            $tarea->id_miembro = $this->responsable($comite->getKey(), $idMiembro);
            $tarea->save();

            return $tarea;
        });
    }

    /**
     * Incluye reasignarla a otro miembro, o dejarla sin asignar (RF-M5-11).
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(TareaComite $tarea, array $datos, ?int $idMiembro): TareaComite
    {
        return $this->comites->enComiteEditable($tarea->comite, function () use ($tarea, $datos, $idMiembro): TareaComite {
            $vigente = $this->vigente($tarea);
            $vigente->fill($datos);
            $vigente->id_miembro = $this->responsable($vigente->id_comite, $idMiembro);
            $vigente->save();

            return $vigente;
        });
    }

    private function vigente(TareaComite $tarea): TareaComite
    {
        return Bloqueo::vigente(TareaComite::query()->whereKey($tarea->getKey()))
            ?? throw new ReglaDeNegocio('Esa tarea ya no está: fue enviada a la papelera.');
    }

    /**
     * RF-M5-06: solo un miembro de ese comité, o nadie.
     */
    private function responsable(int $idComite, ?int $idMiembro): ?int
    {
        if ($idMiembro === null) {
            return null;
        }

        if (Bloqueo::vigente(ComiteMiembro::query()->whereKey($idMiembro)->where('id_comite', $idComite)) === null) {
            throw ValidationException::withMessages(['id_miembro' => 'Elegí a alguien del equipo de este comité.']);
        }

        return $idMiembro;
    }
}
