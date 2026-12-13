<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * La tercera vista del esquema, copiada de `docs/convoca_db_v2.sql` (CLAUDE.md §3.2): presente o ausente por
     * inscripción Confirmada. Una asistencia anulada cuenta como ausente. No filtra por organización: se lee con
     * `join` desde un modelo que sí lo hace.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW vista_asistencia_evento AS
            SELECT
                e.id_organizacion,
                i.id_evento,
                e.nombre_evento,
                i.id_inscripcion,
                p.id_participante,
                p.nombres,
                p.apellidos,
                a.fecha_hora_entrada,
                a.id_registrador,
                CASE WHEN a.id_asistencia IS NULL THEN 'Ausente' ELSE 'Presente' END AS asistencia
            FROM inscripciones i
            JOIN catalogo_estados_inscripcion ei ON ei.id_estado_inscripcion = i.id_estado_inscripcion
            JOIN eventos e ON e.id_evento = i.id_evento
            JOIN participantes p ON p.id_participante = i.id_participante
            LEFT JOIN asistencias_evento a
                   ON a.id_inscripcion = i.id_inscripcion AND a.deleted_at IS NULL
            WHERE ei.nombre_estado_inscripcion = 'Confirmada' AND i.deleted_at IS NULL
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vista_asistencia_evento');
    }
};
