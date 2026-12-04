<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IdentificacionValida implements ValidationRule
{
    /**
     * Valida que la identificacion tenga 10 digitos y sin 4 iguales consecutivos.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valor = (string) $value;

        // 1) Exactamente 10 digitos numericos.
        if (! preg_match('/^\d{10}$/', $valor)) {
            $fail('La identificación debe tener exactamente 10 dígitos numéricos.');
            return;
        }

        // 2) Sin cuatro digitos iguales consecutivos (ej. 1111).
        //    (\d) captura un digito; \1{3} exige ese mismo digito 3 veces mas = 4 seguidos.
        if (preg_match('/(\d)\1{3}/', $valor)) {
            $fail('La identificación no puede tener cuatro dígitos iguales consecutivos.');
        }
    }
}
