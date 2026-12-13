<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoTarea;
use App\Models\TareaComite;
use App\Support\Bloqueo;
use Database\Seeders\CatalogosSeeder;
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

    /**
     * Cambia el estado (RF-M5-07, 08). La transición y, si actúa el responsable, que la tarea siga a su cargo se
     * comprueban dentro del bloqueo, sobre la fila recién leída.
     *
     * @param  int|null  $soloResponsable  el participante que actúa sobre una tarea propia; null si la gestiona
     */
    public function cambiarEstado(TareaComite $tarea, int $estado, ?int $soloResponsable = null): TareaComite
    {
        return $this->comites->enComiteEditable($tarea->comite, function () use ($tarea, $estado, $soloResponsable): TareaComite {
            $vigente = $this->vigente($tarea);

            if ($soloResponsable !== null && (int) $vigente->responsable?->id_participante !== $soloResponsable) {
                throw new ReglaDeNegocio('Esa tarea ya no está a tu cargo.');
            }

            if (! $vigente->puedePasarA($estado)) {
                $nombres = CatalogosSeeder::CATALOGOS[EstadoTarea::class];

                throw new ReglaDeNegocio("Una tarea {$nombres[$vigente->id_estado_tarea]} no puede pasar a {$nombres[$estado]}.");
            }

            $vigente->id_estado_tarea = $estado;
            $vigente->save();

            return $vigente;
        });
    }

    public function eliminar(TareaComite $tarea): void
    {
        $this->comites->enComiteEditable($tarea->comite, fn () => $this->vigente($tarea)->delete());
    }

    /**
     * Vuelve con el responsable que tenía: al quitar a un miembro se desasignan también las de la papelera.
     */
    public function restaurar(TareaComite $tarea): TareaComite
    {
        return $this->comites->enComiteEditable($tarea->comite, function () use ($tarea): TareaComite {
            $tarea->restore();

            return $tarea;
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
