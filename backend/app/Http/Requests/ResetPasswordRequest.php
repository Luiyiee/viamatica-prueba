<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => [
                'required', 'string', 'min:8',
                'regex:/[A-Z]/',        // una mayuscula
                'regex:/[^A-Za-z0-9]/', // un signo
                'regex:/^\S+$/',        // sin espacios
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'password.regex' => 'La contraseña debe tener una mayúscula, un signo y no contener espacios.',
        ];
    }
}
