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

            // persona_id UNICO -> una persona solo puede tener una cuenta (req. 2c).
            // restrictOnDelete: no se puede borrar una persona con cuenta asociada.
            $table->foreignId('persona_id')
                ->unique()
                ->constrained('personas')
                ->restrictOnDelete();

            $table->string('username', 20)->unique();   // req. 2a
            $table->string('email', 120)->unique();      // req. 1: unicidad incluso concurrente
            $table->string('password');                  // solo hash seguro (req. 2b)

            $table->enum('status', ['activo', 'inactivo', 'bloqueado'])
                ->default('activo')
                ->index();

            $table->unsignedTinyInteger('failed_attempts')->default(0); // bloqueo 3er intento
            $table->timestamp('locked_at')->nullable();                 // marca de bloqueo
            $table->timestamp('last_login_at')->nullable();             // ultima sesion

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
