<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Auditoria de acciones administrativas y cambios de estado (req. 3-IV).
        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();
            // Actor: quien realizo la accion (admin). Nullable por si es accion del sistema.
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('accion', 100);            // ej. 'desbloqueo_usuario', 'cambio_estado'
            $table->string('entidad', 50)->nullable(); // modelo/tabla afectada
            $table->unsignedBigInteger('entidad_id')->nullable();
            // detalles en JSON (antes/despues). NUNCA guardar secretos (passwords, tokens).
            $table->json('detalles')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['entidad', 'entidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};
