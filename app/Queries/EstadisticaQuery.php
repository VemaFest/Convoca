<?php

namespace App\Queries;

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Los agrupados que alimentan las gráficas (RF-M8-03): de un evento o, sin él, de toda la organización. Las
 * inscripciones canceladas no cuentan en ninguno.
 */
class EstadisticaQuery
{
    /** Las edades son a la fecha del evento; el último tramo no tiene tope. */
    private const EDADES = ['12 o menos' => 12, '13 a 17' => 17, '18 a 25' => 25, '26 a 40' => 40, '41 o más' => PHP_INT_MAX];

    /**
     * @return array<string, int> fecha 'Y-m-d' => inscripciones, sin huecos entre las dos puntas
     */
    public function porDia(?Evento $evento, Carbon $desde, Carbon $hasta): array
    {
        $totales = $this->vivas($evento)
            ->whereBetween('fecha_inscripcion', [$desde->toDateString(), $hasta->toDateString()])
            ->toBase()
            ->selectRaw('fecha_inscripcion as dia, COUNT(*) as total')
            ->groupBy('fecha_inscripcion')
            ->pluck('total', 'dia');

        $serie = [];
        for ($dia = $desde->copy()->startOfDay(); $dia->lte($hasta); $dia->addDay()) {
            $serie[$dia->toDateString()] = (int) ($totales[$dia->toDateString()] ?? 0);
        }

        return $serie;
    }

    /**
     * @return array<string, int>
     */
    public function porEstado(?Evento $evento): array
    {
        $totales = $this->vivas($evento)->toBase()
            ->selectRaw('id_estado_inscripcion, COUNT(*) as total')
            ->groupBy('id_estado_inscripcion')
            ->pluck('total', 'id_estado_inscripcion');

        return [
            'Confirmadas' => (int) ($totales[EstadoInscripcion::CONFIRMADA] ?? 0),
            'Pendientes' => (int) ($totales[EstadoInscripcion::PENDIENTE] ?? 0),
            'Lista de espera' => (int) ($totales[EstadoInscripcion::LISTA_ESPERA] ?? 0),
        ];
    }

    /**
     * @return array<string, int>
     */
    public function porSexo(Evento $evento): array
    {
        return $this->conParticipante($evento)
            ->join('catalogo_sexo as s', 's.id_sexo', '=', 'p.id_sexo')
            ->toBase()
            ->selectRaw('s.nombre_sexo as nombre, COUNT(*) as total')
            ->groupBy('s.id_sexo', 's.nombre_sexo')
            ->orderBy('s.id_sexo')
            ->pluck('total', 'nombre')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    /**
     * @return array<string, int>
     */
    public function porEdad(Evento $evento): array
    {
        $edades = $this->conParticipante($evento)
            ->toBase()
            ->selectRaw('TIMESTAMPDIFF(YEAR, p.fecha_nacimiento, ?) as edad, COUNT(*) as total', [$evento->fecha_inicio->toDateString()])
            ->groupBy('edad')
            ->get();

        $tramos = array_fill_keys([...array_keys(self::EDADES), 'Sin fecha de nacimiento'], 0);
        foreach ($edades as $fila) {
            $tramo = 'Sin fecha de nacimiento';
            if ($fila->edad !== null) {
                foreach (self::EDADES as $nombre => $hasta) {
                    if ($fila->edad <= $hasta) {
                        $tramo = $nombre;
                        break;
                    }
                }
            }
            $tramos[$tramo] += (int) $fila->total;
        }

        return $tramos;
    }

    /**
     * @return Builder<Inscripcion>
     */
    private function vivas(?Evento $evento): Builder
    {
        return Inscripcion::query()
            ->where('id_estado_inscripcion', '!=', EstadoInscripcion::CANCELADA)
            ->when($evento === null,
                fn (Builder $consulta) => $consulta->whereHas('evento', fn (Builder $e) => $e->where('id_estado_evento', '!=', EstadoEvento::CANCELADO)),
                fn (Builder $consulta) => $consulta->where('inscripciones.id_evento', $evento->getKey()));
    }

    /**
     * @return Builder<Inscripcion>
     */
    private function conParticipante(Evento $evento): Builder
    {
        return $this->vivas($evento)
            ->whereIn('id_estado_inscripcion', [EstadoInscripcion::PENDIENTE, EstadoInscripcion::CONFIRMADA])
            ->join('participantes as p', 'p.id_participante', '=', 'inscripciones.id_participante');
    }
}
