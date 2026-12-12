<?php

/**
 * Tono semántico de cada estado de catálogo (docs/diseno.md §4.3).
 *
 * Es el único lugar donde se decide el color de un estado: las vistas nunca
 * lo escriben. Los tonos válidos son los de `<x-ui.badge>`: neutral, success,
 * warning, info y danger. Los catálogos con id fijo se indexan por id, y los
 * estados que salen de una vista de la base (pago) o que no tienen tabla
 * propia, por nombre. Lo que no aparezca acá se pinta neutral.
 */
return [

    'tonos' => [
        'estado_evento' => [
            1 => 'neutral',   // Borrador
            2 => 'success',   // Abierto
            3 => 'warning',   // Cerrado
            4 => 'info',      // Finalizado
            5 => 'danger',    // Cancelado
        ],

        'estado_inscripcion' => [
            1 => 'warning',   // Pendiente
            2 => 'success',   // Confirmada
            3 => 'info',      // Lista de espera
            4 => 'danger',    // Cancelada
        ],

        'estado_tarea' => [
            1 => 'neutral',   // Pendiente
            2 => 'info',      // En proceso
            3 => 'success',   // Completada
            4 => 'danger',    // Cancelada
        ],

        // Texto que entrega vista_inscripciones_saldo.
        'estado_pago' => [
            'Sin costo' => 'neutral',
            'Pagado' => 'success',
            'Parcial' => 'warning',
            'Pendiente' => 'danger',
        ],

        'estado_organizacion' => [
            'Inactiva' => 'neutral',
            'Activa' => 'success',
            'Plan por vencer' => 'warning',
            'Vencida' => 'danger',
        ],

        'asistencia' => [
            'Presente' => 'success',
        ],
    ],

];
