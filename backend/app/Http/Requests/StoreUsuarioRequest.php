<?php

namespace App\Http\Requests;

use App\Models\Persona;
use App\Rules\IdentificacionValida;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsuarioRequest extends FormRequest
{
    /**
     * La autorizacion fina (solo admin crea usuarios) se aplica en el
     * controlador/politica (Fase 4). Aqui permitimos continuar a la validacion.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::reglas($this->input('identificacion'));
    }

    /**
     * Reglas de validacion de un usuario, reutilizables por el alta individual y por
     * la CARGA MASIVA (misma validacion en ambos caminos).
     *
     * @return array<string, mixed>
     */
    public static function reglas(?string $identificacion): array
    {
        // Si la cedula ya pertenece a una persona con cuenta (p. ej. eliminada), esa
        // fila se REACTIVARA: hay que ignorarla en el unique del username para que se
        // pueda reusar el mismo nombre al reactivar.
        $idReactivable = $identificacion
            ? Persona::where('identificacion', $identificacion)->first()?->usuarios()->value('id')
            : null;

        return [
            // --- Datos de la persona ---
            'nombres'          => ['required', 'string', 'max:60'],
            'apellidos'        => ['required', 'string', 'max:60'],
            // La identificacion NO es "unique:personas": si la persona existe pero su
            // cuenta fue eliminada, se permite recrear (se reutiliza la persona). Solo
            // se rechaza si YA tiene una cuenta ACTIVA (no eliminada).
            'identificacion'   => [
                'required',
                new IdentificacionValida,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $tieneCuentaActiva = Persona::where('identificacion', $value)
                        ->has('usuario') // 'usuario' ya excluye las eliminadas
                        ->exists();
                    if ($tieneCuentaActiva) {
                        $fail('Esa persona ya tiene un usuario activo.');
                    }
                },
            ],
            'fecha_nacimiento' => ['required', 'date', 'before:today'],

            // --- Datos del usuario ---
            // El email NO se recibe: se genera en el service a partir del nombre.
            'username' => [
                'required', 'string', 'min:8', 'max:20',
                'regex:/^[A-Za-z0-9]+$/', // solo alfanumericos
                'regex:/[A-Z]/',          // al menos una mayuscula
                'regex:/[0-9]/',          // al menos un numero
                // Unico, ignorando la cuenta que se reactivara (si es la misma cedula).
                Rule::unique('usuarios', 'username')->ignore($idReactivable),
            ],
            'password' => [
                'required', 'string', 'min:8',
                'regex:/[A-Z]/',          // al menos una mayuscula
                'regex:/[^A-Za-z0-9]/',   // al menos un signo
                'regex:/^\S+$/',          // sin espacios
            ],

            // Roles a asignar (opcional; por defecto sera "Usuario").
            'roles'   => ['sometimes', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ];
    }

    /**
     * Mensajes en espanol y sin filtrar informacion sensible.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::mensajes();
    }

    /** @return array<string, string> */
    public static function mensajes(): array
    {
        return [
            'username.regex'   => 'El usuario debe ser alfanumérico, con al menos una mayúscula y un número.',
            'username.min'     => 'El usuario debe tener entre 8 y 20 caracteres.',
            'username.max'     => 'El usuario debe tener entre 8 y 20 caracteres.',
            'username.unique'  => 'Ese nombre de usuario ya está en uso.',
            'password.regex'   => 'La contraseña debe tener una mayúscula, un signo y no contener espacios.',
            'password.min'     => 'La contraseña debe tener al menos 8 caracteres.',
            'identificacion.unique' => 'Ya existe una persona con esa identificación.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
        ];
    }
}
