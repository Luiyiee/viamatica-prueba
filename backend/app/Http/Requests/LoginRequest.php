<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
            // "login" acepta el correo O el username (requisito 3-I).
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }
}
