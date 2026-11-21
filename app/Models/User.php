<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['nombre', 'email', 'password', 'rol_id', 'activo'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password'        => 'hashed',   // siempre se guarda con hash (bcrypt)
            'activo'          => 'boolean',
            'bloqueado_hasta' => 'datetime',
        ];
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function tieneRol(string $slug): bool
    {
        return $this->rol?->slug === $slug;
    }

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_hasta !== null && $this->bloqueado_hasta->isFuture();
    }

    public function segundosDeBloqueo(): int
    {
        return $this->estaBloqueado() ? (int) ceil(now()->diffInSeconds($this->bloqueado_hasta, true)) : 0;
    }

    /** Nombre de la ruta del panel que le corresponde según su rol. */
    public function rutaPanel(): string
    {
        return match ($this->rol?->slug) {
            Rol::SUPERADMINISTRADOR => 'superadministrador.panel',
            Rol::ADMINISTRADOR      => 'administrador.panel',
            Rol::GESTOR             => 'gestor.panel',
            default                 => 'login',
        };
    }
}
