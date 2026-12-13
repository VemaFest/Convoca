<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Participante;
use Illuminate\Support\Facades\DB;

/**
 * Escrituras de inscripciones, compartidas por la web y la API. Las reglas viven acá y no en las policies, porque
 * `Gate::before` le concede todo al Superadministrador y estas reglas también son para él.
 */
class InscripcionService
{
    public function __construct(private CupoService $cupo) {}

    /**
     * @param  array{fecha_inscripcion?: ?string, observaciones?: ?string}  $datos
     *
     * @throws ReglaDeNegocio si el evento no está Abierto (RN-16) o el participante ya tiene inscripción (RN-12)
     */
    public function inscribir(Evento $evento, Participante $participante, array $datos): Inscripcion
    {
        $this->exigirAbierto($evento);

        return DB::transaction(function () use ($evento, $participante, $datos): Inscripcion {
            $this->cupo->bloquear($evento);
            $this->exigirSinInscripcion($evento, $participante);

            $inscripcion = new Inscripcion([
                'fecha_inscripcion' => $datos['fecha_inscripcion'] ?? now()->toDateString(),
                'observaciones' => $datos['observaciones'] ?? null,
            ]);
            $inscripcion->id_evento = $evento->getKey();
            $inscripcion->id_participante = $participante->getKey();
            $inscripcion->monto = $evento->costo; // RN-06: el precio acordado, copiado; no se recalcula.
            // RN-37: con el cupo lleno de Confirmadas nace en Lista de espera.
            $inscripcion->id_estado_inscripcion = $this->cupo->hayLugar($evento) ? EstadoInscripcion::PENDIENTE : EstadoInscripcion::LISTA_ESPERA;
            $inscripcion->save();

            return $inscripcion;
        });
    }

    /**
     * @throws ReglaDeNegocio
     */
    public function exigirAbierto(Evento $evento): void
    {
        if (! $evento->admiteInscripciones()) {
            throw new ReglaDeNegocio("Solo se inscribe en un evento Abierto, y «{$evento->nombre_evento}» está {$evento->estado->nombre_estado_evento}.");
        }
    }

    /**
     * La inscripción es única por evento y participante, también si está cancelada o en la papelera: se le dice a
     * la persona qué hacer con la que ya existe.
     *
     * @throws ReglaDeNegocio
     */
    private function exigirSinInscripcion(Evento $evento, Participante $participante): void
    {
        $previa = $evento->inscripciones()->withTrashed()->where('id_participante', $participante->getKey())->first();

        if ($previa === null) {
            return;
        }

        $nombre = $participante->nombreCompleto();

        throw new ReglaDeNegocio(match (true) {
            $previa->trashed() => "La inscripción de {$nombre} en este evento está en la papelera: restaurala en vez de crear otra.",
            $previa->id_estado_inscripcion === EstadoInscripcion::CANCELADA => "La inscripción de {$nombre} en este evento está cancelada: reactivala en vez de crear otra.",
            default => "{$nombre} ya tiene una inscripción en este evento.",
        });
    }
}
