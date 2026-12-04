<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();

            // persona_id UNICO -> una persona tiene una sola cuenta, SIEMPRE (req. 2c).
            // Al eliminar no se borra la fila: se marca status='eliminado'; al recrear
            // esa misma cedula se REACTIVA esta misma fila (ver UsuarioService).
            // restrictOnDelete: no se puede borrar una persona con cuenta asociada.
            $table->foreignId('persona_id')
                ->unique()
                ->constrained('personas')
                ->restrictOnDelete();

            $table->string('username', 20)->unique();   // req. 2a
            $table->string('email', 120)->unique();      // req. 1: unico incluso concurrente
            $table->string('password');                  // solo hash seguro (req. 2b)

            // 'eliminado' = baja logica por ESTADO. La fila se conserva (auditoria);
            // al reactivar vuelve a 'activo' (mismo id, mismo correo).
            $table->enum('status', ['activo', 'inactivo', 'bloqueado', 'eliminado'])
                ->default('activo')
                ->index();

            $table->unsignedTinyInteger('failed_attempts')->default(0); // bloqueo 3er intento
            $table->timestamp('locked_at')->nullable();                 // marca de bloqueo
            $table->timestamp('last_login_at')->nullable();             // ultima sesion

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
