<?php

namespace App\Services;

use App\Enums\ResultadoEntrada;
use App\Models\AsistenciaEvento;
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
     */
    public function registrar(?Inscripcion $inscripcion): Entrada
    {
        if ($inscripcion === null) {
            return new Entrada(ResultadoEntrada::NoEncontrado, mensaje: 'No corresponde a ninguna inscripción de esta organización.');
        }

        // Fuera de la transacción: la primera lectura de adentro tiene que ser el bloqueo del evento.
        $evento = $inscripcion->evento;

        return DB::transaction(function () use ($inscripcion, $evento): Entrada {
            // El mismo bloqueo que toma quien cambia el estado del evento o de sus inscripciones (CLAUDE.md §3.1.1).
            Bloqueo::tomar($evento);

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
