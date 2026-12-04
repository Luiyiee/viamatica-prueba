<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UsuarioCrudTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rolNombre, string $username, string $ident): User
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

    public function test_admin_lista_usuarios_paginados(): void
    {
        $admin = $this->usuario('Administrador', 'Admin2025', '1203574901');
        Sanctum::actingAs($admin);

        $this->getJson('/api/usuarios')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    public function test_usuario_comun_no_puede_listar(): void
    {
        $comun = $this->usuario('Usuario', 'Comun2025', '0987654321');
        Sanctum::actingAs($comun);

        $this->getJson('/api/usuarios')->assertStatus(403);
    }

    public function test_admin_crea_usuario_con_correo_generado(): void
    {
        $admin = $this->usuario('Administrador', 'Admin2025', '1203574901');
        Rol::firstOrCreate(['nombre' => 'Usuario']); // rol por defecto
        Sanctum::actingAs($admin);

        $this->postJson('/api/usuarios', [
            'nombres'          => 'Juan Alberto',
            'apellidos'        => 'Piguave Loor',
            'identificacion'   => '1718293041',
            'fecha_nacimiento' => '1992-01-01',
            'username'         => 'JuanP2025',
            'password'         => 'Clave$2025',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.email', 'jpiguavel@mail.com');
    }

    public function test_admin_borra_usuario_de_forma_logica(): void
    {
        $admin = $this->usuario('Administrador', 'Admin2025', '1203574901');
        $comun = $this->usuario('Usuario', 'Comun2025', '0987654321');
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/usuarios/{$comun->id}")->assertOk();

        // Baja logica por estado: la fila sigue en la BD con status='eliminado'.
        $this->assertDatabaseHas('usuarios', ['id' => $comun->id, 'status' => 'eliminado']);
    }

    public function test_tras_eliminar_se_recrea_reactivando_la_misma_cuenta(): void
    {
        $admin = $this->usuario('Administrador', 'Admin2025', '1203574901');
        Rol::firstOrCreate(['nombre' => 'Usuario']);
        $comun = $this->usuario('Usuario', 'Pedrop2025', '0987654321');
        $correoOriginal = $comun->email;
        Sanctum::actingAs($admin);

        // 1) Eliminar (status -> eliminado).
        $this->deleteJson("/api/usuarios/{$comun->id}")->assertOk();
        $this->assertDatabaseHas('usuarios', ['id' => $comun->id, 'status' => 'eliminado']);

        // 2) Recrear la MISMA cedula -> REACTIVA la misma fila (mismo id, mismo correo).
        $this->postJson('/api/usuarios', [
            'nombres'          => 'Pedro',
            'apellidos'        => 'Perez',
            'identificacion'   => '0987654321', // misma cedula
            'fecha_nacimiento' => '1990-01-01',
            'username'         => 'Pedrop2025',  // mismo username
            'password'         => 'Clave$2025',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.id', $comun->id); // es la MISMA fila

        // No se duplican filas: UNA sola cuenta por persona, ahora activa y con su correo.
        $this->assertSame(1, User::where('persona_id', $comun->persona_id)->count());
        $this->assertDatabaseHas('usuarios', [
            'id' => $comun->id, 'status' => 'activo', 'email' => $correoOriginal,
        ]);
    }

    public function test_filtro_por_status(): void
    {
        $admin = $this->usuario('Administrador', 'Admin2025', '1203574901');
        $inactivo = $this->usuario('Usuario', 'Comun2025', '0987654321');
        $inactivo->forceFill(['status' => 'inactivo'])->save();
        Sanctum::actingAs($admin);

        $resp = $this->getJson('/api/usuarios?status=inactivo')->assertOk();
        $this->assertCount(1, $resp->json('data'));
        $this->assertSame('inactivo', $resp->json('data.0.status'));
    }
}
