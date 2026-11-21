<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    public const SUPERADMINISTRADOR = 'superadministrador';
    public const ADMINISTRADOR = 'administrador';
    public const GESTOR = 'gestor';

    protected $table = 'roles';

    protected $fillable = ['nombre', 'slug'];

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'rol_id');
    }
}
