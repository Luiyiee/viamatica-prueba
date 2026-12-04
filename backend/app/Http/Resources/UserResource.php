<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Da forma consistente a la respuesta JSON de un usuario.
 * Nunca incluye el password (no esta aqui).
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->id,
            'username' => $this->username,
            'email'    => $this->email,
            'status'   => $this->status,
            'persona'  => [
                'id'               => $this->persona?->id,
                'nombres'          => $this->persona?->nombres,
                'apellidos'        => $this->persona?->apellidos,
                'identificacion'   => $this->persona?->identificacion,
                'fecha_nacimiento' => $this->persona?->fecha_nacimiento?->toDateString(),
            ],
            'roles'         => $this->roles->pluck('nombre'),
            'last_login_at' => $this->last_login_at,
            'created_at'    => $this->created_at,
        ];
    }
}
