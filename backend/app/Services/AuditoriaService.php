<?php

namespace App\Services;

use App\Models\Auditoria;

/**
 * Registra acciones administrativas y cambios de estado (requisito 3-IV).
 * Nunca se guardan secretos (passwords, tokens) en los detalles.
 */
class AuditoriaService
{
    /**
     * @param  array<string, mixed>  $detalles
     */
    public function registrar(
        ?int $actorId,
        string $accion,
        ?string $entidad = null,
        ?int $entidadId = null,
        array $detalles = [],
    ): Auditoria {
        return Auditoria::create([
            'usuario_id' => $actorId,
            'accion'     => $accion,
            'entidad'    => $entidad,
            'entidad_id' => $entidadId,
            'detalles'   => $detalles,
            'ip'         => request()->ip(),
        ]);
    }
}
