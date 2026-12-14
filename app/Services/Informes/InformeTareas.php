<?php

namespace App\Services\Informes;

use App\Models\ComiteEvento;
use App\Models\EstadoTarea;
use App\Models\TareaComite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Las tareas de cada comité de un evento, con responsable, fecha límite y estado (RF-M8-07). */
class InformeTareas extends Informe
{
    public function titulo(): string
    {
        return 'Informe de tareas por comité';
    }

    public function columnas(): array
    {
        return ['Comité', 'Tarea', 'Responsable', 'Fecha límite', 'Estado'];
    }

    public function campos(array $filtros): array
    {
        // Todos los comités, con su evento: al filtrar sin recargar solo se redibuja la tabla, así que una lista que
        // dependiera del evento elegido se quedaría vacía.
        $comites = ComiteEvento::query()->with('evento')->orderBy('nombre_comite')->orderBy('id_comite')->get()
            ->mapWithKeys(fn (ComiteEvento $comite): array => [$comite->getKey() => $comite->nombre_comite.' ('.$comite->evento?->nombre_evento.')'])
            ->all();
        $estados = EstadoTarea::query()->orderBy('id_estado_tarea')->pluck('nombre_estado_tarea', 'id_estado_tarea')->all();

        return [
            'evento' => $this->campoEvento(),
            'comite' => ['etiqueta' => 'Comité', 'tipo' => 'lista', 'opciones' => $comites, 'vacio' => 'Todos'],
            'estado' => ['etiqueta' => 'Estado', 'tipo' => 'lista', 'opciones' => $estados, 'vacio' => 'Todos'],
        ];
    }

    public function consulta(array $filtros): ?Builder
    {
        $evento = $this->evento($filtros);

        return $evento === null ? null : TareaComite::query()
            ->whereHas('comite', fn (Builder $comite) => $comite->where('id_evento', $evento->getKey()))
            ->when(filled($filtros['comite'] ?? null), fn (Builder $c) => $c->where('id_comite', (int) $filtros['comite']))
            ->when(filled($filtros['estado'] ?? null), fn (Builder $c) => $c->where('id_estado_tarea', (int) $filtros['estado']))
            ->with(['comite', 'responsable.participante', 'estado'])
            ->orderBy('id_comite')
            ->orderByRaw('fecha_limite is null')
            ->orderBy('fecha_limite')
            ->orderBy('id_tarea');
    }

    /**
     * @param  TareaComite  $registro
     */
    public function fila(Model $registro): array
    {
        return [
            $registro->comite->nombre_comite,
            $registro->titulo,
            $registro->responsable?->participante?->nombreCompleto() ?? 'Sin responsable',
            (string) $registro->fecha_limite?->format('d/m/Y'),
            $registro->estado->nombre_estado_tarea,
        ];
    }
}
