<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // la policy se aplica en el controlador
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $usuarioId = $this->route('usuario')?->id;

        return [
            // 'sometimes' -> solo se valida si viene en la peticion (edicion parcial).
            'nombres'          => ['sometimes', 'string', 'max:60'],
            'apellidos'        => ['sometimes', 'string', 'max:60'],
            'fecha_nacimiento' => ['sometimes', 'date', 'before:today'],

            'username' => [
                'sometimes', 'string', 'min:8', 'max:20',
                'regex:/^[A-Za-z0-9]+$/', 'regex:/[A-Z]/', 'regex:/[0-9]/',
                // unico, ignorando al propio usuario que se edita.
                Rule::unique('usuarios', 'username')->ignore($usuarioId),
            ],
            'password' => [
                'sometimes', 'nullable', 'string', 'min:8',
                'regex:/[A-Z]/', 'regex:/[^A-Za-z0-9]/', 'regex:/^\S+$/',
            ],

            // Solo el admin podra aplicar estos (se filtra en el controlador).
            'status'  => ['sometimes', 'in:activo,inactivo,bloqueado'],
            'roles'   => ['sometimes', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ];
    }
}
