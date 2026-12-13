<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\Participante;
use App\Support\Bloqueo;
use Closure;

/**
 * Escrituras de los comités, compartidas por la web y la API. Los de un evento Finalizado o Cancelado son de solo
 * lectura. El nombre repetido lo garantiza el UNIQUE de la base.
 */
class ComiteService
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(Evento $evento, array $datos): ComiteEvento
    {
        return $this->enEventoEditable($evento, fn (): ComiteEvento => $evento->comites()->create($datos));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(ComiteEvento $comite, array $datos): ComiteEvento
    {
        return $this->enEventoEditable($comite->evento, function () use ($comite, $datos): ComiteEvento {
            $comite->update($datos);

            return $comite;
        });
    }

    public function eliminar(ComiteEvento $comite): void
    {
        $this->enEventoEditable($comite->evento, fn () => $comite->delete());
    }

    public function restaurar(ComiteEvento $comite): ComiteEvento
    {
        return $this->enEventoEditable($comite->evento, function () use ($comite): ComiteEvento {
            $comite->restore();

            // En la papelera no contaba para impedir que se eliminara a su gente: se mira ahora, con sus filas
            // bloqueadas. Si falta alguien, la transacción deshace la restauración.
            $equipo = $comite->miembros()->pluck('id_participante');

            if (Participante::query()->whereKey($equipo)->lockForUpdate()->pluck('id_participante')->count() < $equipo->count()) {
                throw new ReglaDeNegocio('No se puede restaurar: alguien de su equipo ya no está entre tus participantes. Restauralo primero.');
            }

            return $comite;
        });
    }

    /**
     * Para escribir en lo que cuelga de un comité (su equipo y sus tareas): el evento tiene que admitir cambios y
     * el comité seguir ahí. Las dos cosas se miran bajo el bloqueo del evento, que es el que toma quien lo borra.
     *
     * @template T
     *
     * @param  Closure(): T  $accion
     * @return T
     */
    public function enComiteEditable(ComiteEvento $comite, Closure $accion): mixed
    {
        return $this->enEventoEditable($comite->evento, function () use ($comite, $accion): mixed {
            if (Bloqueo::vigente(ComiteEvento::query()->whereKey($comite->getKey())) === null) {
                throw new ReglaDeNegocio('Ese comité ya no está: fue enviado a la papelera.');
            }

            return $accion();
        });
    }

    public function exigirEditable(Evento $evento): void
    {
        if ($evento->esSoloLectura()) {
            throw new ReglaDeNegocio("Los comités de un evento {$evento->estado->nombre_estado_evento} son de solo lectura.");
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $accion
     * @return T
     */
    private function enEventoEditable(Evento $evento, Closure $accion): mixed
    {
        return Bloqueo::sobre([$evento], function () use ($evento, $accion): mixed {
            $this->exigirEditable($evento);

            return $accion();
        });
    }
}
