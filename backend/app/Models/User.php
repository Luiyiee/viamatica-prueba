<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // El modelo de autenticacion apunta a la tabla "usuarios" (del diagrama).
    protected $table = 'usuarios';

    protected $fillable = [
        'persona_id',
        'username',
        'email',
        'password',
        'status',
        'failed_attempts',
        'locked_at',
        'last_login_at',
    ];

    // Nunca se exponen en respuestas JSON.
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            // 'hashed': al asignar $user->password = 'texto', Eloquent lo hashea solo (req. 2b).
            'password' => 'hashed',
            'locked_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    // --- Relaciones ---

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_usuario', 'usuario_id', 'rol_id');
    }

    public function bitacoras(): HasMany
    {
        return $this->hasMany(BitacoraAcceso::class, 'usuario_id');
    }

    public function auditorias(): HasMany
    {
        return $this->hasMany(Auditoria::class, 'usuario_id');
    }

    // --- Helpers de negocio ---

    public function hasRole(string $nombre): bool
    {
        return $this->roles->contains('nombre', $nombre);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Administrador');
    }

    public function estaBloqueado(): bool
    {
        return $this->status === 'bloqueado';
    }

    public function estaEliminado(): bool
    {
        return $this->status === 'eliminado';
    }

    /** Scope para excluir las cuentas eliminadas (baja logica por estado). */
    public function scopeNoEliminados($query)
    {
        return $query->where('status', '!=', 'eliminado');
    }
}
