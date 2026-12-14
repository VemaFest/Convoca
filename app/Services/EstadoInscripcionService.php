<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Participante;
use App\Support\Bloqueo;
use Illuminate\Support\Facades\DB;

/**
 * La máquina de estados de la inscripción (ERS §8.3), compartida por la web y la API. Confirmar es lo que asigna
 * el lugar (RN-38): solo ahí, y al reactivar (RN-39), se mira el cupo.
 */
class EstadoInscripcionService
{
    private const TRANSICIONES = [
        EstadoInscripcion::PENDIENTE => [EstadoInscripcion::CONFIRMADA, EstadoInscripcion::LISTA_ESPERA, EstadoInscripcion::CANCELADA],
        EstadoInscripcion::CONFIRMADA => [EstadoInscripcion::CANCELADA],
        EstadoInscripcion::LISTA_ESPERA => [EstadoInscripcion::CONFIRMADA, EstadoInscripcion::PENDIENTE, EstadoInscripcion::CANCELADA],
        // Reactivar: se pide Pendiente; con el cupo lleno termina en Lista de espera.
        EstadoInscripcion::CANCELADA => [EstadoInscripcion::PENDIENTE],
    ];

    public function __construct(private CupoService $cupo, private EnviarGafeteService $envio) {}

    /**
     * Los estados a los que puede pasar, con el nombre de la acción. Vacío si el evento ya no deja cambiarla.
     *
     * @return array<int, string>
     */
    public function acciones(Inscripcion $inscripcion): array
    {
        if (! $inscripcion->evento->permiteCambiarInscripciones()) {
            return [];
        }

        $desde = $inscripcion->id_estado_inscripcion;
        $acciones = [];

        foreach (self::TRANSICIONES[$desde] as $destino) {
            $acciones[$destino] = match ($destino) {
                EstadoInscripcion::CONFIRMADA => $desde === EstadoInscripcion::LISTA_ESPERA ? 'Promover' : 'Confirmar',
                EstadoInscripcion::LISTA_ESPERA => 'Pasar a Lista de espera',
                EstadoInscripcion::PENDIENTE => $desde === EstadoInscripcion::CANCELADA ? 'Reactivar' : 'Volver a Pendiente',
                EstadoInscripcion::CANCELADA => 'Cancelar inscripción',
            };
        }

        return $acciones;
    }

    /**
     * @return string|null el aviso cuando quedó en un estado distinto del pedido, con el motivo (RN-38: nunca en
     *                     silencio)
     *
     * @throws ReglaDeNegocio si la transición no existe, el evento no la admite o no hay lugar para promover
     */
    public function cambiar(Inscripcion $inscripcion, int $destino): ?string
    {
        // Fuera de la transacción: la primera lectura de adentro tiene que ser el bloqueo del evento.
        $evento = $inscripcion->evento;

        $aviso = DB::transaction(function () use ($inscripcion, $evento, $destino): ?string {
            $this->cupo->bloquear($evento);
            $evento->refresh();
            // Con la fila bloqueada: dos peticiones a la vez no deciden sobre el mismo estado viejo.
            $inscripcion->setRawAttributes(Inscripcion::query()->whereKey($inscripcion->getKey())->lockForUpdate()->firstOrFail()->getAttributes(), true);

            $this->exigirModificable($evento);
            $desde = $inscripcion->id_estado_inscripcion;

            if (! in_array($destino, self::TRANSICIONES[$desde], true)) {
                throw new ReglaDeNegocio("Una inscripción {$this->nombre($desde)} no puede pasar a {$this->nombre($destino)}.");
            }

            $aviso = null;
            $reactiva = $desde === EstadoInscripcion::CANCELADA;

            if ($reactiva) {
                $this->exigirParticipanteActivo($inscripcion->participante, 'reactivar');
            }

            if (($destino === EstadoInscripcion::CONFIRMADA || $reactiva) && ! $this->cupo->hayLugar($evento)) {
                $nombre = $inscripcion->participante->nombreCompleto();

                if ($desde === EstadoInscripcion::LISTA_ESPERA) {
                    throw new ReglaDeNegocio("No se puede promover a {$nombre}: el cupo de {$evento->cupo} sigue lleno de inscripciones confirmadas. Queda en Lista de espera.");
                }

                $aviso = $reactiva
                    ? "{$nombre} se reactivó en Lista de espera: el cupo de {$evento->cupo} está lleno de inscripciones confirmadas."
                    : "No se confirmó a {$nombre}: el cupo de {$evento->cupo} está lleno de inscripciones confirmadas. Pasó a Lista de espera y se puede promover cuando se libere un lugar.";
                $destino = EstadoInscripcion::LISTA_ESPERA;
            }

            // El monto no se toca: el precio quedó congelado con la primera inscripción (RN-40).
            $inscripcion->id_estado_inscripcion = $destino;
            $inscripcion->save();
            $inscripcion->unsetRelation('estado');

            return $aviso;
        });

        // Ya confirmada y guardada, le llega su entrada (RF-M7-09). Si quedó en otro estado, no sale nada.
        $this->envio->alConfirmar($inscripcion);

        return $aviso;
    }

    /**
     * Promover es confirmar a quien está en la lista de espera (RF-M3-08).
     *
     * @throws ReglaDeNegocio
     */
    public function promover(Inscripcion $inscripcion): ?string
    {
        if ($inscripcion->id_estado_inscripcion !== EstadoInscripcion::LISTA_ESPERA) {
            throw new ReglaDeNegocio('Solo se promueve desde la Lista de espera.');
        }

        return $this->cambiar($inscripcion, EstadoInscripcion::CONFIRMADA);
    }

    /**
     * RN-41.
     *
     * @throws ReglaDeNegocio
     */
    public function exigirModificable(Evento $evento): void
    {
        if (! $evento->permiteCambiarInscripciones()) {
            throw new ReglaDeNegocio("Las inscripciones de un evento {$evento->estado->nombre_estado_evento} no cambian.");
        }
    }

    /**
     * RN-47: bloquea al participante, el mismo bloqueo que toma quien lo elimina, y exige que siga fuera de la
     * papelera. Solo dentro de una transacción.
     *
     * @throws ReglaDeNegocio
     */
    public function exigirParticipanteActivo(Participante $participante, string $accion): void
    {
        Bloqueo::tomar($participante);

        if ($participante->trashed()) {
            throw new ReglaDeNegocio("No se puede {$accion}: {$participante->nombreCompleto()} está en la papelera de participantes. Restauralo primero.");
        }
    }

    private function nombre(int $estado): string
    {
        return EstadoInscripcion::withTrashed()->findOrFail($estado)->nombre_estado_inscripcion;
    }
}
