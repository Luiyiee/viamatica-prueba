<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Excepcion de autenticacion que se renderiza sola como JSON con su codigo HTTP.
 * Laravel llama automaticamente a render() cuando se lanza.
 */
class AuthException extends Exception
{
    public function __construct(string $message, private readonly int $status = 401)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
