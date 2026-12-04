<?php

namespace Database\Seeders;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $rolAdmin = Rol::where('nombre', 'Administrador')->first();
        $rolUsuario = Rol::where('nombre', 'Usuario')->first();

        // Transaccion: persona + usuario se crean juntos o no se crea nada.
        DB::transaction(function () use ($rolAdmin, $rolUsuario) {
            // --- Administrador ---
            $personaAdmin = Persona::firstOrCreate(
                ['identificacion' => '1203574901'],
                ['nombres' => 'Juan Alberto', 'apellidos' => 'Piguave Loor', 'fecha_nacimiento' => '1990-05-12']
            );
            $admin = User::firstOrCreate(
                ['username' => 'JuanP2025'],
                [
                    'persona_id' => $personaAdmin->id,
                    'email' => 'jpiguavel@mail.com',
                    'password' => 'Admin$2025', // el cast 'hashed' lo hashea automaticamente
                    'status' => 'activo',
                ]
            );
            $admin->roles()->syncWithoutDetaching([$rolAdmin->id]);

            // --- Usuario comun ---
            $personaUser = Persona::firstOrCreate(
                ['identificacion' => '0987654321'],
                ['nombres' => 'Maria Fernanda', 'apellidos' => 'Lopez Vera', 'fecha_nacimiento' => '1995-09-23']
            );
            $comun = User::firstOrCreate(
                ['username' => 'MariaL2025'],
                [
                    'persona_id' => $personaUser->id,
                    'email' => 'mlopezv@mail.com',
                    'password' => 'Clave$2025',
                    'status' => 'activo',
                ]
            );
            $comun->roles()->syncWithoutDetaching([$rolUsuario->id]);
        });
    }
}
