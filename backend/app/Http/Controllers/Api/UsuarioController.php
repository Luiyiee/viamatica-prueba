<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /** Desbloquea una cuenta (solo admin, sobre no-admins). */
    public function desbloquear(User $usuario, Request $request): JsonResponse
    {
        $this->authorize('manage', $usuario);

        $usuario->forceFill([
            'status'          => 'activo',
            'failed_attempts' => 0,
            'locked_at'       => null,
        ])->save();

        $this->auditoria->registrar(
            $request->user()->id,
            'desbloqueo_usuario',
            'usuarios',
            $usuario->id,
            ['username' => $usuario->username],
        );

        return response()->json(['message' => 'Usuario desbloqueado.']);
    }

    /** Cambia el estado de una cuenta (solo admin, sobre no-admins). */
    public function cambiarEstado(User $usuario, Request $request): JsonResponse
    {
        $this->authorize('manage', $usuario);

        $data = $request->validate([
            'status' => ['required', 'in:activo,inactivo,bloqueado'],
        ]);

        $anterior = $usuario->status;
        $usuario->forceFill(['status' => $data['status']])->save();

        $this->auditoria->registrar(
            $request->user()->id,
            'cambio_estado',
            'usuarios',
            $usuario->id,
            ['de' => $anterior, 'a' => $data['status']],
        );

        return response()->json(['message' => 'Estado actualizado.']);
    }
}
