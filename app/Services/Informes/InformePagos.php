<?php

namespace App\Services\Informes;

use App\Models\MetodoPago;
use App\Models\Pago;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Los pagos registrados, por método y rango de fechas (RF-M8-06). Los anulados no cuentan. Solo el Administrador. */
class InformePagos extends Informe
{
    public function titulo(): string
    {
        return 'Informe de pagos';
    }

    public function permiso(): string
    {
        return 'ver-informe-pagos';
    }

    public function columnas(): array
    {
        return ['Fecha', 'Participante', 'Evento', 'Método', 'Referencia', 'Monto'];
    }

    public function campos(array $filtros): array
    {
        return [
            'evento' => $this->campoEvento('Todos'),
            'metodo' => ['etiqueta' => 'Método', 'tipo' => 'lista', 'opciones' => $this->metodos(), 'vacio' => 'Todos'],
            'desde' => ['etiqueta' => 'Desde', 'tipo' => 'fecha'],
            'hasta' => ['etiqueta' => 'Hasta', 'tipo' => 'fecha'],
        ];
    }

    public function consulta(array $filtros): Builder
    {
        return $this->filtrados($filtros)
            ->with(['inscripcion.participante', 'inscripcion.evento', 'metodo'])
            ->orderBy('fecha_pago')
            ->orderBy('id_pago');
    }

    /**
     * Una línea por método con pagos, y el total. Las dos sumas las hace la base (CLAUDE.md §3.7).
     */
    public function totales(array $filtros): array
    {
        $porMetodo = $this->filtrados($filtros)->toBase()
            ->selectRaw('id_metodo_pago, SUM(monto) as total')
            ->groupBy('id_metodo_pago')
            ->orderBy('id_metodo_pago')
            ->pluck('total', 'id_metodo_pago');

        $nombres = $this->metodos();
        $totales = [];
        foreach ($porMetodo as $metodo => $total) {
            $totales[$nombres[$metodo]] = (float) $total;
        }

        return $totales + ['Total' => (float) $this->filtrados($filtros)->sum('monto')];
    }

    /**
     * @param  Pago  $registro
     */
    public function fila(Model $registro): array
    {
        return [
            $registro->fecha_pago->format('d/m/Y'),
            (string) $registro->inscripcion->participante?->nombreCompleto(),
            (string) $registro->inscripcion->evento?->nombre_evento,
            $registro->metodo->nombre_metodo_pago,
            (string) $registro->referencia,
            (float) $registro->monto,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Pago>
     */
    private function filtrados(array $filtros): Builder
    {
        $evento = $this->evento($filtros);

        return Pago::query()
            ->whereHas('inscripcion', fn (Builder $inscripcion) => $inscripcion->when($evento !== null, fn (Builder $c) => $c->where('id_evento', $evento->getKey())))
            ->when(filled($filtros['metodo'] ?? null), fn (Builder $c) => $c->where('id_metodo_pago', (int) $filtros['metodo']))
            ->when(filled($filtros['desde'] ?? null), fn (Builder $c) => $c->whereDate('fecha_pago', '>=', $filtros['desde']))
            ->when(filled($filtros['hasta'] ?? null), fn (Builder $c) => $c->whereDate('fecha_pago', '<=', $filtros['hasta']));
    }

    /**
     * @return array<int, string>
     */
    private function metodos(): array
    {
        return MetodoPago::withTrashed()->orderBy('id_metodo_pago')->pluck('nombre_metodo_pago', 'id_metodo_pago')->all();
    }
}
