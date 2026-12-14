<?php

namespace App\Services\Informes;

/** Los informes que hay, por la clave que llevan en la dirección. */
final class Informes
{
    /** @var array<string, class-string<Informe>> */
    public const CLASES = [
        'inscripciones' => InformeInscripciones::class,
        'asistencia' => InformeAsistencia::class,
        'pagos' => InformePagos::class,
        'tareas' => InformeTareas::class,
    ];

    /** Cómo se llama cada pestaña. */
    public const PESTANAS = [
        'inscripciones' => 'Inscripciones',
        'asistencia' => 'Asistencia',
        'pagos' => 'Pagos',
        'tareas' => 'Tareas',
    ];
}
