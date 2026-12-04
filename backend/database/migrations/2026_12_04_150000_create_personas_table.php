<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 60);
            $table->string('apellidos', 60);
            // Identificacion unica a nivel de BD (req. 2c). Es unica GLOBAL porque
            // una cedula identifica a una persona para siempre: si la persona vuelve
            // a registrarse, se REUTILIZA esta fila (no se duplica ni se borra).
            // Reglas de formato (10 digitos, sin 4 iguales consecutivos) se validan
            // en la capa de aplicacion (Form Request).
            $table->string('identificacion', 10)->unique();
            $table->date('fecha_nacimiento');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};
