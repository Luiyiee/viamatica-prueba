<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opcion extends Model
{
    protected $table = 'opciones';

    protected $fillable = [
        'nombre',
        'ruta',
        'icono',
        'padre_id',
        'orden',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    // Menu jerarquico: una opcion puede tener un padre y varios hijos.
    public function padre(): BelongsTo
    {
        return $this->belongsTo(Opcion::class, 'padre_id');
    }

    public function hijos(): HasMany
    {
        return $this->hasMany(Opcion::class, 'padre_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_opcion', 'opcion_id', 'rol_id');
    }
}
