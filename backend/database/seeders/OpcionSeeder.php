<?php

namespace Database\Seeders;

use App\Models\Opcion;
use App\Models\Rol;
use Illuminate\Database\Seeder;

class OpcionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Rol::where('nombre', 'Administrador')->first();
        $usuario = Rol::where('nombre', 'Usuario')->first();

        // Cada opcion de menu con los roles que pueden verla.
        $opciones = [
            ['nombre' => 'Bienvenida',   'ruta' => '/bienvenida',   'icono' => 'home',   'orden' => 1, 'roles' => [$admin->id, $usuario->id]],
            ['nombre' => 'Dashboard',    'ruta' => '/dashboard',    'icono' => 'chart',  'orden' => 2, 'roles' => [$admin->id]],
            ['nombre' => 'Usuarios',     'ruta' => '/usuarios',     'icono' => 'users',  'orden' => 3, 'roles' => [$admin->id]],
            ['nombre' => 'Carga Masiva', 'ruta' => '/carga-masiva', 'icono' => 'upload', 'orden' => 4, 'roles' => [$admin->id]],
            ['nombre' => 'Mi Perfil',    'ruta' => '/perfil',       'icono' => 'user',   'orden' => 5, 'roles' => [$admin->id, $usuario->id]],
        ];

        foreach ($opciones as $data) {
            $roles = $data['roles'];
            unset($data['roles']);

            $opcion = Opcion::firstOrCreate(['nombre' => $data['nombre']], $data);
            // syncWithoutDetaching: asigna los roles sin borrar los existentes.
            $opcion->roles()->syncWithoutDetaching($roles);
        }
    }
}
