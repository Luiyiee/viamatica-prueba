<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DuplicidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_correo_duplicado_recibe_sufijo_numerico(): void
    {
        Rol::firstOrCreate(['nombre' => 'Usuario']);
        $service = app(UsuarioService::class);

        // Dos personas distintas con el mismo correo base (jpiguavel).
        $u1 = $service->crear([
            'nombres' => 'Juan Alberto', 'apellidos' => 'Piguave Loor',
            'identificacion' => '1203574901', 'fecha_nacimiento' => '1990-01-01',
            'username' => 'JuanP2025', 'password' => 'Clave$2025',
        ]);
        $u2 = $service->crear([
            'nombres' => 'Julia', 'apellidos' => 'Piguave Loor',
            'identificacion' => '1718293041', 'fecha_nacimiento' => '1992-01-01',
            'username' => 'JuliaP2025', 'password' => 'Clave$2025',
        ]);

        $this->assertSame('jpiguavel@mail.com', $u1->email);
        $this->assertSame('jpiguavel1@mail.com', $u2->email); // sufijo automatico
    }

    public function test_identificacion_duplicada_es_rechazada(): void
    {
        Rol::firstOrCreate(['nombre' => 'Usuario']);
        $rolAdmin = Rol::firstOrCreate(['nombre' => 'Administrador']);

        // Admin para poder crear.
        $personaAdmin = Persona::create([
            'nombres' => 'Admin', 'apellidos' => 'Root',
            'identificacion' => '1102030405', 'fecha_nacimiento' => '1985-01-01',
        ]);
        $admin = User::create([
            'persona_id' => $personaAdmin->id, 'username' => 'Admin2025',
            'email' => 'aroot@mail.com', 'password' => 'Clave$2025', 'status' => 'activo',
        ]);
        $admin->roles()->attach($rolAdmin->id);

        // Persona existente CON una cuenta ACTIVA.
        $personaAna = Persona::create([
            'nombres' => 'Ana', 'apellidos' => 'Perez',
            'identificacion' => '1203574901', 'fecha_nacimiento' => '1990-01-01',
        ]);
        User::create([
            'persona_id' => $personaAna->id, 'username' => 'AnaP2025',
            'email' => 'aperez@mail.com', 'password' => 'Clave$2025', 'status' => 'activo',
        ]);

        Sanctum::actingAs($admin);

        // Intentar crear otra cuenta para esa MISMA cedula (ya tiene activa) -> 422.
        $this->postJson('/api/usuarios', [
            'nombres' => 'Otra', 'apellidos' => 'Persona',
            'identificacion' => '1203574901', 'fecha_nacimiento' => '1991-01-01',
            'username' => 'OtraP2025', 'password' => 'Clave$2025',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('identificacion');
    }
}
