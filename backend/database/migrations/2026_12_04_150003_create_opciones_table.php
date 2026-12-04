<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Opciones del menu. Se cargan desde la BD segun el rol (req. frontend).
        Schema::create('opciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50);
            $table->string('ruta', 100)->nullable();   // ruta del frontend (ej. /usuarios)
            $table->string('icono', 50)->nullable();
            // padre_id para submenus (menu jerarquico). Auto-referencia.
            $table->foreignId('padre_id')->nullable()->constrained('opciones')->nullOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opciones');
    }
};
