<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Participante;
use App\Support\Bloqueo;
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

    /**
     * RN-47: no se elimina con inscripciones activas (no canceladas) en eventos sin terminar. La cascada de
     * RF-M2-09 no se ofrece: se cancelan o se mandan a la papelera primero.
     *
     * @throws ReglaDeNegocio
     */
    public function eliminar(Participante $participante): void
    {
        // Bloqueado antes de contar: todo lo que activa una inscripción suya toma el mismo bloqueo.
        Bloqueo::sobre([$participante], function () use ($participante): void {
            $activas = $participante->inscripciones()
                ->where('id_estado_inscripcion', '!=', EstadoInscripcion::CANCELADA)
                ->whereHas('evento', fn ($evento) => $evento->whereNotIn('id_estado_evento', EstadoEvento::TERMINALES))
                ->count();

            if ($activas > 0) {
                $cuantas = $activas === 1 ? '1 inscripción activa' : "{$activas} inscripciones activas";
                $hacer = $activas === 1 ? 'Cancelala o mandala' : 'Cancelalas o mandalas';

                throw new ReglaDeNegocio("No se puede eliminar a {$participante->nombreCompleto()}: tiene {$cuantas} en eventos sin terminar. {$hacer} a la papelera primero.");
            }

            // Los de un comité o un evento en la papelera no cuentan: los deja fuera el scope del miembro.
            $comites = $participante->membresias()
                ->whereHas('comite.evento', fn ($evento) => $evento->whereNotIn('id_estado_evento', EstadoEvento::TERMINALES))
                ->count();

            if ($comites > 0) {
                $cuantos = $comites === 1 ? '1 comité' : "{$comites} comités";

                throw new ReglaDeNegocio("No se puede eliminar a {$participante->nombreCompleto()}: está en {$cuantos} de eventos sin terminar. Sacá a esa persona del equipo primero.");
            }

            $participante->delete();
        });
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
