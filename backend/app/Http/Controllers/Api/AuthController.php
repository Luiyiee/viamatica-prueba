<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $usuario = $this->auth->login(
            $request->validated('login'),
            $request->validated('password'),
            $request,
        );

        return response()->json([
            'message' => 'Sesión iniciada.',
            'user'    => $this->perfil($usuario),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request);

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->perfil($request->user())]);
    }

    /**
     * Arma el perfil del usuario + su menu segun rol (menu desde la BD).
     *
     * @return array<string, mixed>
     */
    private function perfil(User $usuario): array
    {
        $usuario->loadMissing('persona', 'roles.opciones');

        // Menu: opciones de todos sus roles, sin repetir, ordenadas.
        $menu = $usuario->roles
            ->flatMap(fn ($rol) => $rol->opciones)
            ->unique('id')
            ->sortBy('orden')
            ->values()
            ->map(fn ($o) => [
                'id'       => $o->id,
                'nombre'   => $o->nombre,
                'ruta'     => $o->ruta,
                'icono'    => $o->icono,
                'padre_id' => $o->padre_id,
                'orden'    => $o->orden,
            ]);

        return [
            'id'               => $usuario->id,
            'username'         => $usuario->username,
            'email'            => $usuario->email,
            'nombres'          => $usuario->persona?->nombres,
            'apellidos'        => $usuario->persona?->apellidos,
            'identificacion'   => $usuario->persona?->identificacion,
            'fecha_nacimiento' => $usuario->persona?->fecha_nacimiento?->format('Y-m-d'),
            'roles'            => $usuario->roles->pluck('nombre'),
            'last_login_at'    => $usuario->last_login_at,
            'menu'             => $menu,
        ];
    }
}
