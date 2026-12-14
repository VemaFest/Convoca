<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Los paneles por la API (ERS §6.10). */
class DashboardController extends Controller
{
    public function __construct(private DashboardService $panel) {}

    public function organizacion(Request $request): JsonResponse
    {
        Gate::authorize('ver-panel');
        $datos = $this->panel->organizacion($request->integer('evento') ?: null);
        $resumen = fn (?Evento $evento): ?array => $evento === null ? null : [
            'id_evento' => $evento->getKey(),
            'nombre_evento' => $evento->nombre_evento,
            'fecha_inicio' => $evento->fecha_inicio->toDateTimeString(),
        ];

        return response()->json(['data' => [
            'evento_en_curso' => $resumen($datos['evento']),
            'entradas' => $datos['entradas'],
            'proximos_eventos' => $datos['proximos']->map($resumen)->values(),
            'eventos_por_estado' => $datos['eventosPorEstado'],
            'participantes' => $datos['participantes'],
            'inscripciones_del_mes' => $datos['inscripcionesDelMes'],
            'total_recaudado' => $datos['recaudado'],
            'pagos' => $datos['pagos'],
        ]]);
    }

    public function evento(Evento $evento): JsonResponse
    {
        Gate::authorize('ver-panel');
        $datos = $this->panel->evento($evento);

        return response()->json(['data' => [
            'id_evento' => $evento->getKey(),
            'nombre_evento' => $evento->nombre_evento,
            'cupo' => $evento->cupo,
            'inscripciones_confirmadas' => $datos['confirmadas'],
            'cupos_disponibles' => $datos['disponibles'],
            'total_pagado' => $datos['pagado'],
            'saldo_por_cobrar' => $datos['pagos']['por_cobrar'],
            'presentes' => $datos['entradas']['presentes'],
            'porcentaje_asistencia' => $datos['asistencia'],
        ]]);
    }

    public function plataforma(Request $request): JsonResponse
    {
        abort_unless($request->user()->esSuperadministrador(), 403);
        $datos = $this->panel->plataforma();
        $una = fn (Organizacion $o): array => [
            'id_organizacion' => $o->getKey(),
            'nombre_organizacion' => $o->nombre_organizacion,
            'estado' => $o->estado(),
            'fecha_vencimiento' => $o->fecha_vencimiento?->toDateString(),
            'eventos' => $o->eventos_count,
            'participantes' => $o->participantes_count,
        ];

        return response()->json(['data' => [
            'organizaciones_activas' => $datos['activas'],
            'eventos' => $datos['eventos'],
            'participantes' => $datos['participantes'],
            'por_vencer' => $datos['porVencer']->map($una),
            'organizaciones' => $datos['organizaciones']->map($una),
        ]]);
    }
}
