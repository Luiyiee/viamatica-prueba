<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    /** Crea un usuario activo de prueba con rol Usuario. */
    private function crearUsuario(array $overrides = []): User
    {
        $rol = Rol::create(['nombre' => 'Usuario']);

        $persona = Persona::create([
            'nombres'          => 'Ana',
            'apellidos'        => 'Perez',
            'identificacion'   => '1203574901',
            'fecha_nacimiento' => '1990-01-01',
        ]);

        $user = User::create(array_merge([
            'persona_id' => $persona->id,
            'username'   => 'AnaP2025',
            'email'      => 'aperez@mail.com',
            'password'   => 'Clave$2025',
            'status'     => 'activo',
        ], $overrides));

        $user->roles()->attach($rol->id);

        return $user;
    }

    /** Origin de un dominio "stateful" para que Sanctum use la sesion por cookie. */
    private function spaHeaders(): array
    {
        return ['Origin' => 'http://localhost:5173'];
    }

    public function test_login_exitoso_con_username(): void
    {
        $this->crearUsuario();

        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['login' => 'AnaP2025', 'password' => 'Clave$2025'])
            ->assertOk()
            ->assertJsonPath('user.username', 'AnaP2025');
    }

    public function test_login_exitoso_con_correo(): void
    {
        $this->crearUsuario();

        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['login' => 'aperez@mail.com', 'password' => 'Clave$2025'])
            ->assertOk();
    }

    public function test_password_incorrecto_devuelve_401(): void
    {
        $this->crearUsuario();

        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['login' => 'AnaP2025', 'password' => 'incorrecta'])
            ->assertStatus(401);
    }

    public function test_bloqueo_al_tercer_intento_fallido(): void
    {
        $user = $this->crearUsuario();

        // 3 intentos con contrasena incorrecta.
        for ($i = 0; $i < 3; $i++) {
            $this->withHeaders($this->spaHeaders())
                ->postJson('/api/login', ['login' => 'AnaP2025', 'password' => 'incorrecta']);
        }

        // La cuenta queda bloqueada.
        $this->assertSame('bloqueado', $user->fresh()->status);

        // Aun con la contrasena correcta, ahora responde 423 (bloqueada).
        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['login' => 'AnaP2025', 'password' => 'Clave$2025'])
            ->assertStatus(423);
    }

    public function test_anti_enumeracion_usuario_inexistente(): void
    {
        // Un usuario que no existe devuelve el MISMO mensaje que una contrasena mala.
        $this->withHeaders($this->spaHeaders())
            ->postJson('/api/login', ['login' => 'NoExiste', 'password' => 'x'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Credenciales inválidas.');
    }
}
