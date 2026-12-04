<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function crearUsuario(): User
    {
        $persona = Persona::create([
            'nombres' => 'Ana', 'apellidos' => 'Perez',
            'identificacion' => '1203574901', 'fecha_nacimiento' => '1990-01-01',
        ]);

        return User::create([
            'persona_id' => $persona->id,
            'username'   => 'AnaP2025',
            'email'      => 'aperez@mail.com',
            'password'   => 'Clave$2025',
            'status'     => 'activo',
        ]);
    }

    public function test_forgot_responde_generico_para_evitar_enumeracion(): void
    {
        $this->crearUsuario();

        $msgExiste = $this->postJson('/api/forgot-password', ['email' => 'aperez@mail.com'])
            ->assertOk()->json('message');

        $msgNoExiste = $this->postJson('/api/forgot-password', ['email' => 'nadie@mail.com'])
            ->assertOk()->json('message');

        // Mismo mensaje: no se revela si el correo existe.
        $this->assertSame($msgExiste, $msgNoExiste);
    }

    public function test_reset_cambia_la_contrasena_con_token_valido(): void
    {
        $user = $this->crearUsuario();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token'    => $token,
            'email'    => $user->email,
            'password' => 'Nueva$2025',
        ])->assertOk();

        // La nueva contrasena quedo guardada (hasheada).
        $this->assertTrue(Hash::check('Nueva$2025', $user->fresh()->password));
    }

    public function test_token_es_de_un_solo_uso(): void
    {
        $user = $this->crearUsuario();
        $token = Password::createToken($user);

        // Primer uso: exitoso.
        $this->postJson('/api/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'Nueva$2025',
        ])->assertOk();

        // Segundo uso del MISMO token: rechazado.
        $this->postJson('/api/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'Otra$2025',
        ])->assertStatus(422);
    }
}
