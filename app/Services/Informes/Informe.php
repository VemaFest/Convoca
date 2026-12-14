<?php

namespace App\Services\Informes;

use App\Models\Evento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Un informe (RF-M8-04 a 07): qué filtros tiene, qué filas trae y con qué columnas. La pantalla, el PDF, el Excel y la
 * API salen de acá, así que no pueden decir cosas distintas.
 */
abstract class Informe
{
    abstract public function titulo(): string;

    /** El gate que hace falta para verlo. */
    public function permiso(): string
    {
        return 'ver-panel';
    }

    /**
     * @return array<int, string>
     */
    abstract public function columnas(): array;

    /**
     * Los filtros del formulario. `tipo`: busqueda, lista o fecha.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, array{etiqueta: string, tipo: string, opciones?: array<int|string, string>, vacio?: string}>
     */
    abstract public function campos(array $filtros): array;

    /**
     * Null mientras falte un filtro obligatorio.
     *
     * @param  array<string, mixed>  $filtros
     * @return Builder<covariant Model>|null
     */
    abstract public function consulta(array $filtros): ?Builder;

    /**
     * Los valores de una fila, en el orden de `columnas()`. El dinero va como float solo para mostrarlo: acá no se
     * opera con él.
     *
     * @return array<int, string|int|float>
     */
    abstract public function fila(Model $registro): array;

    /**
     * Totales que van debajo del informe.
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, float>
     */
    public function totales(array $filtros): array
    {
        return [];
    }

    /**
     * Los filtros puestos, con sus nombres, para el encabezado del exportado (RF-M8-09).
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, string>
     */
    public function descripcion(array $filtros): array
    {
        $puestos = [];
        foreach ($this->campos($filtros) as $nombre => $campo) {
            $valor = $filtros[$nombre] ?? null;
            if (filled($valor)) {
                $puestos[$campo['etiqueta']] = $campo['tipo'] === 'fecha'
                    ? Carbon::parse($valor)->format('d/m/Y')
                    : (string) ($campo['opciones'][$valor] ?? $valor);
            }
        }

        return $puestos;
    }

    /**
     * @return array{etiqueta: string, tipo: string, opciones: array<int, string>, vacio: string}
     */
    protected function campoEvento(string $vacio = 'Elegí un evento'): array
    {
        $opciones = Evento::query()->orderByDesc('fecha_inicio')->orderByDesc('id_evento')->get()
            ->mapWithKeys(fn (Evento $evento): array => [$evento->getKey() => $evento->nombre_evento.' ('.$evento->fecha_inicio->format('d/m/Y').')'])
            ->all();

        return ['etiqueta' => 'Evento', 'tipo' => 'lista', 'opciones' => $opciones, 'vacio' => $vacio];
    }

    /**
     * El evento del filtro, o null si no se eligió. Uno de otra organización no existe (404).
     *
     * @param  array<string, mixed>  $filtros
     */
    protected function evento(array $filtros): ?Evento
    {
        return filled($filtros['evento'] ?? null) ? Evento::query()->findOrFail((int) $filtros['evento']) : null;
    }
}
