<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BitacoraAcceso extends Model
{
    protected $table = 'bitacora_accesos';

    // Registro de auditoria inmutable: solo se escribe created_at, nunca se actualiza.
    const UPDATED_AT = null;

    protected $fillable = [
        'usuario_id',
        'identificador',
        'evento',
        'resultado',
        'ip',
        'user_agent',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
