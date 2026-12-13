<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Los datos derivados del módulo 3, copiados de `docs/convoca_db_v2.sql` (CLAUDE.md §3.2): no se recalculan en
     * Eloquent. Las dos dejan fuera los pagos anulados y las inscripciones borradas (RN-44). La tercera vista del
     * esquema, `vista_asistencia_evento`, llega con su tabla en el módulo 4.
     *
     * No llevan el filtro de organización: se leen con `join` desde un modelo que sí lo lleva.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vista_inscripciones_saldo AS
            SELECT
                i.id_inscripcion,
                i.id_evento,
                i.id_participante,
                i.monto,
                COALESCE(SUM(pg.monto), 0) AS total_pagado,
                i.monto - COALESCE(SUM(pg.monto), 0) AS saldo,
                CASE
                    WHEN i.monto = 0 THEN 'Sin costo'
                    WHEN COALESCE(SUM(pg.monto), 0) >= i.monto THEN 'Pagado'
                    WHEN COALESCE(SUM(pg.monto), 0) > 0 THEN 'Parcial'
                    ELSE 'Pendiente'
                END AS estado_pago
            FROM inscripciones i
            LEFT JOIN pagos pg ON pg.id_inscripcion = i.id_inscripcion AND pg.deleted_at IS NULL
            WHERE i.deleted_at IS NULL
            GROUP BY i.id_inscripcion, i.id_evento, i.id_participante, i.monto
            SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vista_eventos_resumen AS
            SELECT
                e.id_organizacion,
                e.id_evento,
                e.nombre_evento,
                t.nombre_tipo_evento,
                es.nombre_estado_evento AS estado,
                e.fecha_inicio,
                e.cupo,
                (SELECT COUNT(*) FROM inscripciones i
                   JOIN catalogo_estados_inscripcion ei ON ei.id_estado_inscripcion = i.id_estado_inscripcion
                  WHERE i.id_evento = e.id_evento AND ei.nombre_estado_inscripcion = 'Confirmada'
                    AND i.deleted_at IS NULL) AS inscritos_confirmados,
                CASE WHEN e.cupo IS NULL THEN NULL
                     ELSE e.cupo - (SELECT COUNT(*) FROM inscripciones i
                                      JOIN catalogo_estados_inscripcion ei ON ei.id_estado_inscripcion = i.id_estado_inscripcion
                                     WHERE i.id_evento = e.id_evento AND ei.nombre_estado_inscripcion = 'Confirmada'
                                       AND i.deleted_at IS NULL)
                END AS cupos_disponibles,
                (SELECT COALESCE(SUM(pg.monto), 0) FROM pagos pg
                   JOIN inscripciones i ON i.id_inscripcion = pg.id_inscripcion
                  WHERE i.id_evento = e.id_evento AND pg.deleted_at IS NULL
                    AND i.deleted_at IS NULL) AS total_pagado
            FROM eventos e
            JOIN catalogo_tipos_evento t ON t.id_tipo_evento = e.id_tipo_evento
            JOIN catalogo_estados_evento es ON es.id_estado_evento = e.id_estado_evento
            WHERE e.deleted_at IS NULL
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vista_eventos_resumen');
        DB::statement('DROP VIEW IF EXISTS vista_inscripciones_saldo');
    }
};
