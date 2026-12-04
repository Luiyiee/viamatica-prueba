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
                    // 1) Crear la persona.
                    $persona = Persona::create([
                        'nombres'          => $datos['nombres'],
                        'apellidos'        => $datos['apellidos'],
                        'identificacion'   => $datos['identificacion'],
                        'fecha_nacimiento' => $datos['fecha_nacimiento'],
                    ]);

                    // 2) Resolver el correo unico (con bloqueo).
                    $email = $this->resolverCorreoUnico($base);

                    // 3) Crear el usuario. El cast 'hashed' cifra el password solo.
                    $usuario = User::create([
                        'persona_id' => $persona->id,
                        'username'   => $datos['username'],
                        'email'      => $email,
                        'password'   => $datos['password'],
                        'status'     => 'activo',
                    ]);

                    // 4) Asignar roles (los indicados, o "Usuario" por defecto).
                    $roles = $datos['roles'] ?? [];
                    if (empty($roles)) {
                        $rolDefecto = Rol::where('nombre', 'Usuario')->value('id');
                        $roles = $rolDefecto ? [$rolDefecto] : [];
                    }
                    $usuario->roles()->sync($roles);

                    return $usuario;
                });
            } catch (QueryException $e) {
                // Si fue una colision de UNIQUE (correo duplicado por carrera),
                // reintentamos: el siguiente intento calculara el proximo sufijo.
                if ($this->esViolacionUnica($e) && $intento < $maxIntentos) {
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
     * withTrashed(): incluye usuarios borrados logicamente, porque la restriccion
     * UNIQUE de la BD tambien los cuenta.
     */
    private function resolverCorreoUnico(string $base): string
    {
        $patron = $base . '%' . GeneradorCorreoService::DOMINIO;

        $ocupados = User::withTrashed()
            ->where('email', 'like', $patron)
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
     * Detecta si la excepcion es una violacion de clave unica en MySQL (error 1062).
     */
    private function esViolacionUnica(QueryException $e): bool
    {
        return ($e->errorInfo[1] ?? null) === 1062;
    }
}
