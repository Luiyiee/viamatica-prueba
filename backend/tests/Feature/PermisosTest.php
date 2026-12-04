<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuarioConRol(string $rolNombre, string $username, string $ident): User
    {
        $rol = Rol::firstOrCreate(['nombre' => $rolNombre]);

        $persona = Persona::create([
            'nombres' => 'Test', 'apellidos' => 'User',
            'identificacion' => $ident, 'fecha_nacimiento' => '1990-01-01',
        ]);

        $user = User::create([
            'persona_id' => $persona->id,
            'username'   => $username,
            'email'      => strtolower($username) . '@mail.com',
            'password'   => 'Clave$2025',
            'status'     => 'activo',
        ]);
        $user->roles()->attach($rol->id);

        return $user;
    }

    public function test_admin_puede_desbloquear_usuario_comun(): void
    {
        $admin = $this->crearUsuarioConRol('Administrador', 'Admin2025', '1203574901');
        $comun = $this->crearUsuarioConRol('Usuario', 'Comun2025', '0987654321');
        $comun->forceFill(['status' => 'bloqueado'])->save();

        Sanctum::actingAs($admin);

        $this->postJson("/api/usuarios/{$comun->id}/desbloquear")->assertOk();
        $this->assertSame('activo', $comun->fresh()->status);
    }

    public function test_usuario_comun_no_puede_desbloquear(): void
    {
        $comun = $this->crearUsuarioConRol('Usuario', 'Comun2025', '0987654321');
        $otro  = $this->crearUsuarioConRol('Usuario', 'Otro2025', '1102030405');

        Sanctum::actingAs($comun);

        $this->postJson("/api/usuarios/{$otro->id}/desbloquear")->assertStatus(403);
    }

    public function test_admin_no_puede_gestionar_a_otro_admin(): void
    {
        $admin1 = $this->crearUsuarioConRol('Administrador', 'AdminA2025', '1203574901');
        $admin2 = $this->crearUsuarioConRol('Administrador', 'AdminB2025', '0987654321');

        Sanctum::actingAs($admin1);

        // No se permite gestionar a otro administrador.
        $this->postJson("/api/usuarios/{$admin2->id}/desbloquear")->assertStatus(403);
    }
}
