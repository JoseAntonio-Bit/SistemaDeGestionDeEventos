<?php

namespace App\Models;

use App\Models\Scopes\PagoVigenteScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    public const METODOS = ['efectivo', 'transferencia', 'tarjeta'];

    protected $fillable = ['evento_id', 'registrado_por', 'monto', 'fecha_pago', 'metodo', 'referencia', 'notas'];

    protected static function booted(): void
    {
        static::addGlobalScope(new PagoVigenteScope());
    }

    protected function casts(): array
    {
        return [
            'monto'      => 'decimal:2',
            'fecha_pago' => 'date',
            'anulado_at' => 'datetime',
        ];
    }

    public function estaAnulado(): bool
    {
        return $this->anulado_at !== null;
    }

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class);
    }

    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }
}
