<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rol extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'rol_usuario', 'rol_id', 'usuario_id');
    }

    // Opciones de menu que este rol puede ver.
    public function opciones(): BelongsToMany
    {
        return $this->belongsToMany(Opcion::class, 'rol_opcion', 'rol_id', 'opcion_id');
    }
}
