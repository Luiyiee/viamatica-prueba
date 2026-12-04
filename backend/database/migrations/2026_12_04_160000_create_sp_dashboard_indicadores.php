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
    -- La baja es por ESTADO (status='eliminado'), ya no hay columna deleted_at.
    SELECT
        (SELECT COUNT(*) FROM usuarios WHERE status <> 'eliminado') AS total_usuarios,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'activo')     AS activos,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'inactivo')   AS inactivos,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'bloqueado')  AS bloqueados,
        (SELECT COUNT(*) FROM usuarios WHERE status = 'eliminado')  AS eliminados,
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
