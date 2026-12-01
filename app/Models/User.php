<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['nombre', 'email', 'password', 'rol_id', 'activo', 'creado_por', 'activado_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password'        => 'hashed',   // siempre se guarda con hash (bcrypt)
            'activo'          => 'boolean',
            'bloqueado_hasta' => 'datetime',
            'activado_at'     => 'datetime',
        ];
    }

    // ---------- Relaciones ----------

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /** Quien dio de alta esta cuenta. */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    /** Cuentas que esta persona dio de alta. */
    public function usuariosCreados(): HasMany
    {
        return $this->hasMany(User::class, 'creado_por');
    }

    /** Gestores dados de alta por este administrador. */
    public function gestores(): HasMany
    {
        return $this->usuariosCreados()
            ->whereHas('rol', fn ($q) => $q->where('slug', Rol::GESTOR));
    }

    /** Enlaces de invitación o restablecimiento de contraseña pendientes. */
    public function tokensCuenta(): HasMany
    {
        return $this->hasMany(TokenCuenta::class, 'user_id');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'creado_por');
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class, 'creado_por');
    }

    // ---------- Jerarquía y visibilidad ----------

    /**
     * IDs de los usuarios cuyos datos puede ver esta cuenta.
     *  - superadministrador: null (= todo)
     *  - administrador: él + los gestores que dio de alta
     *  - gestor: solo él
     */
    public function idsVisibles(): ?array
    {
        return match ($this->rol?->slug) {
            Rol::SUPERADMINISTRADOR => null,
            Rol::ADMINISTRADOR      => $this->gestores()->pluck('users.id')->push($this->id)->all(),
            default                 => [$this->id],
        };
    }

    /** URL de una ruta del panel del propio rol. Ej.: $usuario->ruta('eventos.index'). */
    public function ruta(string $nombre, mixed $parametros = []): string
    {
        return route($this->rol->slug . '.' . $nombre, $parametros);
    }

    // ---------- Estado de la cuenta ----------

    /** Invitada pero sin activar: la persona todavía no crea su contraseña. */
    public function estaPendiente(): bool
    {
        return $this->activado_at === null;
    }

    /** 'pendiente' | 'activa' | 'desactivada' */
    public function estadoCuenta(): string
    {
        return match (true) {
            $this->estaPendiente() => 'pendiente',
            ! $this->activo        => 'desactivada',
            default                => 'activa',
        };
    }

    // ---------- Sesión / bloqueo ----------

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
