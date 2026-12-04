<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Persona extends Model
{
    use HasFactory;

    protected $table = 'personas';

    protected $fillable = [
        'nombres',
        'apellidos',
        'identificacion',
        'fecha_nacimiento',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
        ];
    }

    // La cuenta ACTIVA de la persona (excluye las eliminadas). Hay como maximo una
    // cuenta por persona: lo garantiza el indice UNIQUE en usuarios.persona_id.
    public function usuario(): HasOne
    {
        return $this->hasOne(User::class, 'persona_id')->where('status', '!=', 'eliminado');
    }

    // Todas las cuentas que ha tenido la persona (incluye el historial eliminado).
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'persona_id');
    }
}
