<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\Participante;
use App\Support\Bloqueo;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras del equipo de un comité, compartidas por la web y la API. Todas pasan por
 * `ComiteService::enComiteEditable()`. Quien suma a una persona bloquea su fila, la misma que bloquea quien la
 * elimina. Que no esté dos veces lo garantiza el UNIQUE de la base.
 */
class ComiteMiembroService
{
    public function __construct(private readonly ComiteService $comites) {}

    public function agregar(ComiteEvento $comite, int $idParticipante, int $idRol): ComiteMiembro
    {
        return $this->comites->enComiteEditable($comite, function () use ($comite, $idParticipante, $idRol): ComiteMiembro {
            $participante = Bloqueo::vigente(Participante::query()->whereKey($idParticipante));

            if ($participante === null) {
                throw ValidationException::withMessages(['id_participante' => 'Elegí un participante de tu organización.']);
            }

            $miembro = $comite->miembros()->make(['id_rol_comite' => $idRol]);
            $miembro->id_participante = $participante->getKey();
            $miembro->save();

            return $miembro->setRelation('participante', $participante);
        });
    }

    public function cambiarRol(ComiteMiembro $miembro, int $idRol): ComiteMiembro
    {
        return $this->comites->enComiteEditable($miembro->comite, function () use ($miembro, $idRol): ComiteMiembro {
            $vigente = Bloqueo::vigente(ComiteMiembro::query()->whereKey($miembro->getKey()))
                ?? throw new ReglaDeNegocio('Esa persona ya no está en el comité.');

            $vigente->update(['id_rol_comite' => $idRol]);

            return $vigente;
        });
    }

    /**
     * Sus tareas quedan sin responsable, también las de la papelera: al restaurarlas no vuelven con alguien que ya
     * no está. Una por una, para que quede quién las cambió.
     */
    public function eliminar(ComiteMiembro $miembro): void
    {
        $this->comites->enComiteEditable($miembro->comite, function () use ($miembro): void {
            foreach ($miembro->tareas()->withTrashed()->get() as $tarea) {
                $tarea->id_miembro = null;
                $tarea->save();
            }

            $miembro->delete();
        });
    }

    /**
     * No vuelve quien ya fue eliminado como participante: se bloquea su fila, la misma que bloquea quien lo elimina.
     */
    public function restaurar(ComiteMiembro $miembro): ComiteMiembro
    {
        return $this->comites->enComiteEditable($miembro->comite, function () use ($miembro): ComiteMiembro {
            if (Bloqueo::vigente(Participante::query()->whereKey($miembro->id_participante)) === null) {
                throw new ReglaDeNegocio('No se puede restaurar: esa persona ya no está entre tus participantes. Restaurala primero.');
            }

            $miembro->restore();

            return $miembro;
        });
    }
}
