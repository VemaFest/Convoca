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

    /*
     * Días antes de `fecha_vencimiento` desde los que una organización cuenta
     * como «Plan por vencer». Por modalidad de cobro, indexado por id: un solo
     * umbral dejaría marcada a toda organización mensual o avisaría tarde en la
     * anual. Gratuito (1) y Por evento (4) no vencen y no llevan umbral: sin
     * entrada, nunca está por vencer.
     */
    'dias_por_vencer' => [
        2 => 7,    // Mensual
        3 => 30,   // Anual
    ],

    /*
     * Cómo se llama y qué avisa cada paso del ciclo de un evento, indexado por el id del estado de destino. Las
     * clases van escritas completas: Tailwind no genera las que se arman por partes.
     */
    'cambios_de_estado_evento' => [
        2 => ['accion' => 'Abrir', 'boton' => 'btn-primary', 'consecuencia' => 'El evento acepta inscripciones y aparece en el portal público. No puede volver a Borrador.'],
        3 => ['accion' => 'Cerrar', 'boton' => 'btn-primary', 'consecuencia' => 'El evento deja de aceptar inscripciones. No se puede volver a abrir.'],
        4 => ['accion' => 'Finalizar', 'boton' => 'btn-primary', 'consecuencia' => 'El evento queda como Finalizado y de solo lectura. No se puede deshacer.'],
        5 => ['accion' => 'Cancelar evento', 'boton' => 'btn-danger', 'consecuencia' => 'El evento queda Cancelado y de solo lectura. No se puede deshacer.'],
    ],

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

        // El estado de pago sale de la vista como texto (RF-M3-17).
        'estado_pago' => ['Sin costo' => 'neutral', 'Pagado' => 'success', 'Parcial' => 'warning', 'Pendiente' => 'danger'],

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

        // Texto que entrega vista_asistencia_evento.
        'asistencia' => ['Presente' => 'success', 'Ausente' => 'neutral'],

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
