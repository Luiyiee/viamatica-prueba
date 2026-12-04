<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Auditoria de accesos: inicios, cierres e intentos fallidos (req. 3-II).
        Schema::create('bitacora_accesos', function (Blueprint $table) {
            $table->id();
            // usuario_id nullable: un intento fallido puede ser de un usuario que no existe.
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            // Lo que el cliente escribio (username o email). Sirve para auditar
            // intentos a cuentas inexistentes sin exponer esa info al cliente.
            $table->string('identificador', 120);
            $table->enum('evento', ['login', 'logout', 'intento_fallido']);
            $table->string('resultado', 100)->nullable();
            $table->ipAddress('ip')->nullable();
            $table->text('user_agent')->nullable();
            // Solo created_at: un registro de auditoria no se modifica.
            $table->timestamp('created_at')->nullable();

            // Indices para los calculos del dashboard (conteo de intentos fallidos, etc.)
            $table->index(['usuario_id', 'evento']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora_accesos');
    }
};
