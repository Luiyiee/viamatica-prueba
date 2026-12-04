<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pivote: que opciones de menu ve cada rol.
        Schema::create('rol_opcion', function (Blueprint $table) {
            $table->foreignId('rol_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('opcion_id')->constrained('opciones')->cascadeOnDelete();
            $table->primary(['rol_id', 'opcion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_opcion');
    }
};
