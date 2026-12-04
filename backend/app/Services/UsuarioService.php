<?php

namespace App\Services;

use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Logica de negocio para crear usuarios.
 *
 * Garantiza la UNICIDAD DEL CORREO incluso ante peticiones concurrentes
 * combinando: transaccion + bloqueo (lockForUpdate) + reintento + restriccion
 * UNIQUE de la base de datos como red de seguridad final.
 */
class UsuarioService
{
    public function __construct(
        private readonly GeneradorCorreoService $generador,
    ) {}

    /**
     * Crea persona + usuario de forma atomica y segura ante concurrencia.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): User
    {
        $base = $this->generador->correoBase($datos['nombres'], $datos['apellidos']);

        $maxIntentos = 5;

        for ($intento = 1; ; $intento++) {
            try {
                return DB::transaction(function () use ($datos, $base) {
                    // 1) Persona: una cedula = una persona para siempre. Si ya existe
                    //    (p. ej. tenia una cuenta eliminada), se REUTILIZA y se
                    //    actualizan sus datos; si no, se crea. lockForUpdate evita que
                    //    dos registros concurrentes de la misma cedula la dupliquen.
                    $persona = Persona::where('identificacion', $datos['identificacion'])
                        ->lockForUpdate()
                        ->first();

                    if ($persona) {
                        $persona->update([
                            'nombres'          => $datos['nombres'],
                            'apellidos'        => $datos['apellidos'],
                            'fecha_nacimiento' => $datos['fecha_nacimiento'],
                        ]);
                    } else {
                        $persona = Persona::create([
                            'nombres'          => $datos['nombres'],
                            'apellidos'        => $datos['apellidos'],
                            'identificacion'   => $datos['identificacion'],
                            'fecha_nacimiento' => $datos['fecha_nacimiento'],
                        ]);
                    }

                    // 2) Cuenta: si la persona ya tiene una fila (p. ej. eliminada), se
                    //    REACTIVA esa misma fila (mismo id, MISMO correo). Si no, se crea.
                    $usuario = User::where('persona_id', $persona->id)
                        ->lockForUpdate()
                        ->first();

                    if ($usuario) {
                        // Reactivacion: se actualizan credenciales/datos y vuelve a activo.
                        $usuario->forceFill([
                            'username'        => $datos['username'],
                            'password'        => $datos['password'], // el cast 'hashed' lo cifra
                            'status'          => 'activo',
                            'failed_attempts' => 0,
                            'locked_at'       => null,
                        ])->save();
                    } else {
                        // Cuenta nueva: se genera el correo unico (con bloqueo).
                        $usuario = User::create([
                            'persona_id' => $persona->id,
                            'username'   => $datos['username'],
                            'email'      => $this->resolverCorreoUnico($base),
                            'password'   => $datos['password'],
                            'status'     => 'activo',
                        ]);
                    }

                    // 3) Asignar roles (los indicados, o "Usuario" por defecto).
                    $roles = $datos['roles'] ?? [];
                    if (empty($roles)) {
                        $rolDefecto = Rol::where('nombre', 'Usuario')->value('id');
                        $roles = $rolDefecto ? [$rolDefecto] : [];
                    }
                    $usuario->roles()->sync($roles);

                    return $usuario;
                });
            } catch (QueryException $e) {
                // Solo reintentamos si la colision fue del CORREO (carrera por el
                // mismo sufijo): el siguiente intento recalcula el proximo libre.
                // Otras colisiones (persona/username) son conflictos reales -> se
                // propagan (la validacion ya los filtra en el caso normal).
                if ($this->esColisionCorreo($e) && $intento < $maxIntentos) {
                    continue;
                }
                throw $e;
            }
        }
    }

    /**
     * Devuelve el primer correo disponible para el "base" dado.
     *
     * Bloquea (lockForUpdate) las filas cuyo correo coincide con el patron, de
     * modo que una peticion concurrente con el mismo base espere a que esta
     * transaccion termine antes de calcular su propio sufijo.
     *
     * Considera TODOS los correos existentes (incluidas cuentas eliminadas), porque
     * el email es unico GLOBAL: una cuenta eliminada conserva su correo y no debe
     * reutilizarse.
     */
    private function resolverCorreoUnico(string $base): string
    {
        $patron = $base . '%' . GeneradorCorreoService::DOMINIO;

        $ocupados = User::where('email', 'like', $patron)
            ->lockForUpdate()
            ->pluck('email')
            ->all();

        for ($sufijo = 0; ; $sufijo++) {
            $candidato = $this->generador->componer($base, $sufijo);
            if (! in_array($candidato, $ocupados, true)) {
                return $candidato;
            }
        }
    }

    /**
     * Detecta si la excepcion es una colision de clave unica DEL CORREO.
     * errorInfo[1] === 1062 (MySQL) o 19 (SQLite) y el mensaje referencia el email.
     */
    private function esColisionCorreo(QueryException $e): bool
    {
        $codigo = $e->errorInfo[1] ?? null;
        $esUnica = $codigo === 1062 || $codigo === 19;
        $mensaje = (string) ($e->errorInfo[2] ?? $e->getMessage());

        return $esUnica && str_contains($mensaje, 'email');
    }
}
