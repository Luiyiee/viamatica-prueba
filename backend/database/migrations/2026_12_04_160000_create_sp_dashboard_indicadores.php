<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // El procedimiento es especifico de MySQL. En los tests (sqlite) se omite.
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_dashboard_indicadores');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_dashboard_indicadores(IN dias INT)
BEGIN
    SELECT
        (SELECT COUNT(*) FROM usuarios WHERE deleted_at IS NULL) AS total_usuarios,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'activo'    AND deleted_at IS NULL) AS activos,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'bloqueado' AND deleted_at IS NULL) AS bloqueados,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'inactivo'  AND deleted_at IS NULL) AS inactivos,
        (SELECT COUNT(*) FROM sessions) AS sesiones_activas,
        (SELECT COUNT(*) FROM bitacora_accesos
            WHERE evento = 'intento_fallido'
              AND created_at >= (NOW() - INTERVAL dias DAY)) AS intentos_fallidos;
END
SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_dashboard_indicadores');
    }
};
