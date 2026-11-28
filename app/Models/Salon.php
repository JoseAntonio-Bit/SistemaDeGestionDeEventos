<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salon extends Model
{
    protected $table = 'salones';

    protected $fillable = ['nombre', 'capacidad', 'direccion', 'descripcion', 'margen_minutos', 'activo'];

    protected function casts(): array
    {
        return [
            'activo'         => 'boolean',
            'capacidad'      => 'integer',
            'margen_minutos' => 'integer',
        ];
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'salon_id');
    }

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('activo', true);
    }
}
