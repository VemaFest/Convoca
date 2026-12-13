<?php

namespace App\Services;

use App\Enums\ResultadoEntrada;
use App\Exceptions\ReglaDeNegocio;
use App\Models\AsistenciaEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Support\Auditoria;
use App\Support\Bloqueo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

    /**
     * Una sola entrada por inscripción (RF-M4-03, RN-13): la segunda lectura devuelve la hora de la primera, y una
     * anulada se restaura con la hora y el registrador de esta lectura (RF-M4-02, RF-M4-08).
     *
     * Solo entra una inscripción Confirmada (RN-14) de un evento Abierto o Cerrado. `$pantalla` es el evento en cuya
     * puerta se está: el gafete de otro se rechaza (RF-M4-07).
     */
    public function registrar(?Inscripcion $inscripcion, ?Evento $pantalla = null): Entrada
    {
        if ($inscripcion === null) {
            return $this->noEncontrado();
        }

        // Fuera de la transacción: la primera lectura de adentro tiene que ser el bloqueo del evento.
        $evento = $inscripcion->evento;

        return DB::transaction(function () use ($inscripcion, $evento, $pantalla): Entrada {
            // El mismo bloqueo que toma quien cambia el estado del evento o de sus inscripciones (CLAUDE.md §3.1.1).
            Bloqueo::tomar($evento);
            Bloqueo::tomar($inscripcion);

            $rechazo = $this->rechazo($inscripcion, $evento, $pantalla);

            if ($rechazo !== null) {
                return $rechazo;
            }

            $asistencia = Bloqueo::vigente(AsistenciaEvento::withTrashed()->where('id_inscripcion', $inscripcion->getKey()));

            if ($asistencia !== null && ! $asistencia->trashed()) {
                return new Entrada(
                    ResultadoEntrada::YaRegistrado,
                    $inscripcion,
                    $asistencia,
                    "Entró el {$asistencia->fecha_hora_entrada->format('d/m/Y')} a las {$asistencia->fecha_hora_entrada->format('H:i')}.",
                );
            }

            $asistencia ??= new AsistenciaEvento;
            $asistencia->id_inscripcion = $inscripcion->getKey();
            $asistencia->fecha_hora_entrada = now();
            $asistencia->id_registrador = Auth::id();
            $asistencia->trashed() ? $asistencia->restore() : $asistencia->save();

            return new Entrada(ResultadoEntrada::Ok, $inscripcion, $asistencia, aviso: $this->avisoDeSaldo($inscripcion));
        });
    }

    /**
     * Anular una entrada registrada por error (RF-M4-08): borrado suave. Solo mientras se pueda volver a registrar;
     * con el evento terminado no habría cómo deshacerlo.
     *
     * @throws ReglaDeNegocio
     */
    public function anular(AsistenciaEvento $asistencia): void
    {
        $evento = $asistencia->inscripcion->evento;

        Bloqueo::sobre([$evento], function () use ($asistencia, $evento): void {
            if (! $evento->admiteRegistroDeEntrada()) {
                throw new ReglaDeNegocio("No se anula: en un evento {$evento->estado->nombre_estado_evento} no se podría volver a registrar.");
            }

            // Ya anulada por otra petición: no se le cambia quién la anuló.
            Bloqueo::vigente(AsistenciaEvento::query()->whereKey($asistencia->getKey()))?->delete();
        });
    }

    private function rechazo(Inscripcion $inscripcion, Evento $evento, ?Evento $pantalla): ?Entrada
    {
        // Pasó a la papelera entre la lectura y el bloqueo.
        if ($inscripcion->trashed() || $evento->trashed()) {
            return $this->noEncontrado();
        }

        if ($pantalla !== null && ! $pantalla->is($evento)) {
            return new Entrada(ResultadoEntrada::OtroEvento, $inscripcion, mensaje: "Es del evento «{$evento->nombre_evento}».");
        }

        if (! $evento->admiteRegistroDeEntrada()) {
            return new Entrada(ResultadoEntrada::EventoSinEntrada, $inscripcion, mensaje: "En un evento {$evento->estado->nombre_estado_evento} no se registran entradas.");
        }

        if ($inscripcion->id_estado_inscripcion !== EstadoInscripcion::CONFIRMADA) {
            return new Entrada(ResultadoEntrada::NoConfirmada, $inscripcion, mensaje: "La inscripción está en estado {$inscripcion->estado->nombre_estado_inscripcion}: solo entran las Confirmadas.");
        }

        return null;
    }

    private function noEncontrado(): Entrada
    {
        return new Entrada(ResultadoEntrada::NoEncontrado, mensaje: 'No corresponde a ninguna inscripción de esta organización.');
    }

    /**
     * RF-M4-06: con saldo pendiente se deja entrar, se avisa a la puerta y queda en la auditoría. La comparación la
     * hace la base sobre la vista (CLAUDE.md §3.7).
     */
    private function avisoDeSaldo(Inscripcion $inscripcion): ?string
    {
        $saldo = Inscripcion::query()
            ->join('vista_inscripciones_saldo as v', 'v.id_inscripcion', '=', 'inscripciones.id_inscripcion')
            ->whereKey($inscripcion->getKey())
            ->where('v.saldo', '>', 0)
            ->value('v.saldo');

        if ($saldo === null) {
            return null;
        }

        Auditoria::registrar('Entrada con saldo pendiente', Auth::user(), $inscripcion->evento->organizacion, [
            'inscripcion' => $inscripcion->getKey(),
            'saldo' => $saldo,
        ]);

        return 'Tiene saldo pendiente: L '.number_format((float) $saldo, 2).'. Se permite la entrada.';
    }
}
