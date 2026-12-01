<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenCuenta extends Model
{
    public const INVITACION  = 'invitacion';
    public const RESTABLECER = 'restablecer';

    /** Vigencia de cada tipo de enlace, en horas. */
    public const VIGENCIA_HORAS = [
        self::INVITACION  => 72,
        self::RESTABLECER => 24,
    ];

    protected $table = 'tokens_cuenta';

    protected $fillable = ['user_id', 'tipo', 'token_hash', 'expires_at', 'created_by'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function estaVigente(): bool
    {
        return $this->expires_at->isFuture();
    }
}
