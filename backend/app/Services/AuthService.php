<?php

namespace App\Services;

use App\Exceptions\AuthException;
use App\Models\BitacoraAcceso;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Logica de autenticacion: login (por correo o usuario), bloqueo por intentos,
 * sesion unica activa y auditoria de accesos.
 */
class AuthService
{
    /** Numero de intentos fallidos consecutivos que bloquean la cuenta. */
    private const MAX_INTENTOS = 3;

    public function login(string $identificador, string $password, Request $request): User
    {
        // Buscar por correo O por username, excluyendo cuentas eliminadas (una
        // cuenta eliminada se comporta como inexistente -> mismo 401 generico).
        // El where agrupado evita el fallo de precedencia (AND liga mas que OR).
        $usuario = User::where('status', '!=', 'eliminado')
            ->where(function ($q) use ($identificador) {
                $q->where('email', $identificador)
                    ->orWhere('username', $identificador);
            })
            ->first();

        // Anti-enumeracion: si el usuario no existe, respondemos EXACTAMENTE igual
        // que si la contrasena fuera incorrecta (no revelamos si la cuenta existe).
        if (! $usuario) {
            $this->auditar(null, $identificador, 'intento_fallido', 'usuario inexistente', $request);
            throw new AuthException('Credenciales inválidas.', 401);
        }

        // Cuenta bloqueada (por intentos o por un admin).
        if ($usuario->status === 'bloqueado') {
            $this->auditar($usuario->id, $identificador, 'intento_fallido', 'cuenta bloqueada', $request);
            throw new AuthException('La cuenta está bloqueada. Contacte al administrador.', 423);
        }

        // Cuenta inactiva.
        if ($usuario->status === 'inactivo') {
            $this->auditar($usuario->id, $identificador, 'intento_fallido', 'cuenta inactiva', $request);
            throw new AuthException('La cuenta está inactiva.', 403);
        }

        // Verificar la contrasena contra el hash.
        if (! Hash::check($password, $usuario->password)) {
            $this->registrarIntentoFallido($usuario, $identificador, $request);
            throw new AuthException('Credenciales inválidas.', 401);
        }

        // --- Exito ---
        // Reiniciar el contador de intentos (eran "consecutivos") y marcar login.
        $usuario->forceFill([
            'failed_attempts' => 0,
            'last_login_at'   => now(),
        ])->save();

        // Iniciar la sesion en el guard web (crea la cookie HttpOnly).
        Auth::guard('web')->login($usuario);
        $request->session()->regenerate();

        // SESION UNICA: eliminar las otras sesiones de este usuario.
        $this->cerrarOtrasSesiones($usuario->id, $request->session()->getId());

        $this->auditar($usuario->id, $identificador, 'login', 'exitoso', $request);

        return $usuario;
    }

    public function logout(Request $request): void
    {
        $usuario = Auth::guard('web')->user();
        if ($usuario) {
            $this->auditar($usuario->id, $usuario->email, 'logout', 'exitoso', $request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Incrementa el contador y bloquea la cuenta al alcanzar el maximo.
     */
    private function registrarIntentoFallido(User $usuario, string $identificador, Request $request): void
    {
        $usuario->increment('failed_attempts');
        $resultado = 'contraseña incorrecta';

        if ($usuario->failed_attempts >= self::MAX_INTENTOS) {
            $usuario->forceFill([
                'status'    => 'bloqueado',
                'locked_at' => now(),
            ])->save();
            $resultado = 'contraseña incorrecta - cuenta bloqueada';
        }

        $this->auditar($usuario->id, $identificador, 'intento_fallido', $resultado, $request);
    }

    /**
     * Elimina de la tabla sessions las demas sesiones del usuario (sesion unica).
     */
    private function cerrarOtrasSesiones(int $usuarioId, string $sesionActualId): void
    {
        DB::table('sessions')
            ->where('user_id', $usuarioId)
            ->where('id', '!=', $sesionActualId)
            ->delete();
    }

    /**
     * Registra un evento en la bitacora de accesos (auditoria).
     */
    private function auditar(?int $usuarioId, string $identificador, string $evento, string $resultado, Request $request): void
    {
        BitacoraAcceso::create([
            'usuario_id'    => $usuarioId,
            'identificador' => $identificador,
            'evento'        => $evento,
            'resultado'     => $resultado,
            'ip'            => $request->ip(),
            'user_agent'    => $request->userAgent(),
        ]);
    }
}
