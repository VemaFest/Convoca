<?php

namespace App\Services\Informes;

use App\Models\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Queries\InscripcionQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Las inscripciones de un evento con su saldo (RF-M8-04). */
class InformeInscripciones extends Informe
{
    private const PAGOS = ['Sin costo', 'Pagado', 'Parcial', 'Pendiente'];

    public function __construct(private InscripcionQuery $consultas) {}

    public function titulo(): string
    {
        return 'Informe de inscripciones';
    }

    public function columnas(): array
    {
        return ['Participante', 'Identidad', 'Teléfono', 'Correo', 'Fecha', 'Estado', 'Monto', 'Pagado', 'Saldo', 'Pago'];
    }

    public function campos(array $filtros): array
    {
        $estados = EstadoInscripcion::query()->orderBy('id_estado_inscripcion')->pluck('nombre_estado_inscripcion', 'id_estado_inscripcion')->all();

        return [
            'evento' => $this->campoEvento(),
            'q' => ['etiqueta' => 'Buscar', 'tipo' => 'busqueda'],
            'estado' => ['etiqueta' => 'Estado', 'tipo' => 'lista', 'opciones' => $estados, 'vacio' => 'Todos'],
            'pago' => ['etiqueta' => 'Pago', 'tipo' => 'lista', 'opciones' => array_combine(self::PAGOS, self::PAGOS), 'vacio' => 'Todos'],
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
            (string) $registro->participante->telefono,
            (string) $registro->participante->correo_electronico,
            $registro->fecha_inscripcion->format('d/m/Y'),
            $registro->estado->nombre_estado_inscripcion,
            (float) $registro->monto,
            (float) $registro->getAttribute('total_pagado'),
            (float) $registro->getAttribute('saldo'),
            (string) $registro->getAttribute('estado_pago'),
        ];
    }
}
