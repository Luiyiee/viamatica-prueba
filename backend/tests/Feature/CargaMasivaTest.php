<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CargaMasivaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $rol = Rol::firstOrCreate(['nombre' => 'Administrador']);
        Rol::firstOrCreate(['nombre' => 'Usuario']); // rol por defecto para los creados
        $persona = Persona::create([
            'nombres' => 'Admin', 'apellidos' => 'Root',
            'identificacion' => '1203574901', 'fecha_nacimiento' => '1985-01-01',
        ]);
        $admin = User::create([
            'persona_id' => $persona->id, 'username' => 'Admin2025',
            'email' => 'aroot@mail.com', 'password' => 'Clave$2025', 'status' => 'activo',
        ]);
        $admin->roles()->attach($rol->id);

        return $admin;
    }

    public function test_importa_validos_y_reporta_errores_por_fila(): void
    {
        Sanctum::actingAs($this->admin());

        $csv = implode("\n", [
            'nombres,apellidos,identificacion,fecha_nacimiento,username,password',
            'Carlos,Ramirez,1710034065,1991-05-10,CarlosR2025,Clave$2025', // valido
            'Ana,Lopez,1710034065,1992-02-02,AnaL2025,Clave$2025',         // cedula ya usada (fila 1)
            'Mal,Usuario,1718293041,1990-01-01,corto,Clave$2025',          // username invalido
        ]);

        $archivo = UploadedFile::fake()->createWithContent('usuarios.csv', $csv);

        $this->postJson('/api/usuarios/carga-masiva', ['archivo' => $archivo])
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('creados', 1)
            ->assertJsonPath('fallidos', 2);

        $this->assertDatabaseHas('usuarios', ['username' => 'CarlosR2025', 'status' => 'activo']);
        $this->assertDatabaseMissing('usuarios', ['username' => 'AnaL2025']);
    }

    public function test_reprocesar_no_duplica(): void
    {
        Sanctum::actingAs($this->admin());

        $csv = implode("\n", [
            'nombres,apellidos,identificacion,fecha_nacimiento,username,password',
            'Carlos,Ramirez,1710034065,1991-05-10,CarlosR2025,Clave$2025',
        ]);

        $hacer = fn () => $this->postJson('/api/usuarios/carga-masiva', [
            'archivo' => UploadedFile::fake()->createWithContent('usuarios.csv', $csv),
        ]);

        $hacer()->assertOk()->assertJsonPath('creados', 1);
        // Segunda vez: ya tiene cuenta activa -> 0 creados, 1 fallido (no duplica).
        $hacer()->assertOk()->assertJsonPath('creados', 0)->assertJsonPath('fallidos', 1);

        $this->assertSame(1, User::where('username', 'CarlosR2025')->count());
    }

    public function test_usuario_comun_no_puede_cargar(): void
    {
        $rol = Rol::firstOrCreate(['nombre' => 'Usuario']);
        $persona = Persona::create([
            'nombres' => 'Comun', 'apellidos' => 'User',
            'identificacion' => '0987654321', 'fecha_nacimiento' => '1990-01-01',
        ]);
        $comun = User::create([
            'persona_id' => $persona->id, 'username' => 'Comun2025',
            'email' => 'cuser@mail.com', 'password' => 'Clave$2025', 'status' => 'activo',
        ]);
        $comun->roles()->attach($rol->id);
        Sanctum::actingAs($comun);

        $archivo = UploadedFile::fake()->createWithContent('usuarios.csv', "nombres\nX");
        $this->postJson('/api/usuarios/carga-masiva', ['archivo' => $archivo])->assertStatus(403);
    }
}
