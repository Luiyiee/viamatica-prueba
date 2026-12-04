<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Orden importante: roles -> opciones (usan roles) -> usuarios (usan roles).
        $this->call([
            RolSeeder::class,
            OpcionSeeder::class,
            UsuarioSeeder::class,
        ]);
    }
}
