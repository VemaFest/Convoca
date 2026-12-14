<?php

namespace App\Services\Informes;

use App\Models\Inscripcion;
use App\Queries\AsistenciaQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Quién entró y quién faltó, con la hora y quién lo registró (RF-M8-05). Solo las Confirmadas. */
class InformeAsistencia extends Informe
{
    public function __construct(private AsistenciaQuery $consultas) {}

    public function titulo(): string
    {
        return 'Informe de asistencia';
    }

    public function columnas(): array
    {
        return ['Participante', 'Identidad', 'Asistencia', 'Hora de entrada', 'Registró'];
    }

    public function campos(array $filtros): array
    {
        return [
            'evento' => $this->campoEvento(),
            'q' => ['etiqueta' => 'Buscar', 'tipo' => 'busqueda'],
            'asistencia' => ['etiqueta' => 'Asistencia', 'tipo' => 'lista', 'opciones' => ['Presente' => 'Presente', 'Ausente' => 'Ausente'], 'vacio' => 'Todas'],
        ];
    }

    public function consulta(array $filtros): ?Builder
    {
        $evento = $this->evento($filtros);

        return $evento === null ? null : $this->consultas->delEvento($evento, $filtros);
    }

    /**
     * @param  Inscripcion  $registro
     */
    public function fila(Model $registro): array
    {
        return [
            $registro->participante->nombreCompleto(),
            (string) $registro->participante->identidad,
            (string) $registro->getAttribute('asistencia_texto'),
            (string) $registro->asistencia?->fecha_hora_entrada->format('d/m/Y H:i'),
            (string) $registro->asistencia?->registrador?->name,
        ];
    }
}
