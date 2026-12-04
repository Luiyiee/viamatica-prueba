<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    /**
     * Envia el enlace de recuperacion. Responde SIEMPRE lo mismo para no
     * revelar si el correo existe (anti-enumeracion).
     */
    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        Password::sendResetLink($request->only('email'));

        return response()->json([
            'message' => 'Si el correo está registrado, te enviamos un enlace de recuperación.',
        ]);
    }

    /**
     * Cambia la contrasena usando el token. El token es de un solo uso: Laravel
     * lo elimina al completarse el reset. Si expiro o es invalido, falla.
     */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'token'),
            function ($usuario, string $password) {
                $usuario->forceFill([
                    'password'       => $password,     // el cast 'hashed' lo cifra
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Contraseña actualizada correctamente.']);
        }

        return response()->json(['message' => 'El enlace es inválido o ha expirado.'], 422);
    }
}
