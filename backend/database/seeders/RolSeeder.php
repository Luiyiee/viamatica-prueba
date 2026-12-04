<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate -> idempotente: re-ejecutar el seeder no duplica.
        Rol::firstOrCreate(['nombre' => 'Administrador'], ['descripcion' => 'Acceso total al sistema']);
        Rol::firstOrCreate(['nombre' => 'Usuario'], ['descripcion' => 'Usuario comun con acceso limitado']);
    }
}
