<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Genera el correo a partir del nombre de la persona.
 *
 * Regla (prueba): inicial del primer nombre + primer apellido + inicial del
 * segundo apellido. Ej: "Juan Alberto Piguave Loor" -> "jpiguavel@mail.com".
 *
 * Esta clase es LOGICA PURA (no accede a la base de datos), por lo que es
 * facilmente testeable de forma unitaria.
 */
class GeneradorCorreoService
{
    public const DOMINIO = '@mail.com';

    /**
     * Devuelve la parte local del correo SIN sufijo ni dominio. Ej: "jpiguavel".
     */
    public function correoBase(string $nombres, string $apellidos): string
    {
        $primerNombre = $this->primeraPalabra($nombres);

        $partesApellido = $this->palabras($apellidos);
        $primerApellido  = $partesApellido[0] ?? '';
        $segundoApellido = $partesApellido[1] ?? '';

        $local = mb_substr($primerNombre, 0, 1)   // inicial primer nombre
            . $primerApellido                      // primer apellido completo
            . mb_substr($segundoApellido, 0, 1);   // inicial segundo apellido

        return $this->normalizar($local);
    }

    /**
     * Arma el correo completo. $sufijo = 0 -> sin numero; 1,2,3... -> con numero.
     * Ej: componer('jpiguavel', 0) = "jpiguavel@mail.com"
     *     componer('jpiguavel', 1) = "jpiguavel1@mail.com"
     */
    public function componer(string $base, int $sufijo = 0): string
    {
        return $base . ($sufijo > 0 ? $sufijo : '') . self::DOMINIO;
    }

    /**
     * Normaliza: quita tildes/enie, pasa a minusculas y deja solo [a-z0-9].
     */
    private function normalizar(string $texto): string
    {
        $ascii = Str::ascii($texto);          // "Piguavé" -> "Piguave", "ñ" -> "n"
        $ascii = mb_strtolower($ascii);
        return preg_replace('/[^a-z0-9]/', '', $ascii);
    }

    private function primeraPalabra(string $texto): string
    {
        return $this->palabras($texto)[0] ?? '';
    }

    /** @return array<int, string> */
    private function palabras(string $texto): array
    {
        $texto = trim($texto);
        if ($texto === '') {
            return [];
        }
        return preg_split('/\s+/', $texto);
    }
}
