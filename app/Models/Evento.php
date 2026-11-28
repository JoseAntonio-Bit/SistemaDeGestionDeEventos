<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evento extends Model
{
    use SoftDeletes;

    public const PENDIENTE  = 'pendiente';
    public const CONFIRMADO = 'confirmado';
    public const FINALIZADO = 'finalizado';
    public const CANCELADO  = 'cancelado';

    /** Un evento está "activo" mientras no se haya finalizado ni cancelado. */
    public const ESTADOS_ACTIVOS = [self::PENDIENTE, self::CONFIRMADO];

    public const ESTADOS = [self::PENDIENTE, self::CONFIRMADO, self::FINALIZADO, self::CANCELADO];

    protected $fillable = [
        'nombre', 'descripcion', 'cliente_id', 'salon_id', 'creado_por',
        'lugar', 'fecha_inicio', 'fecha_fin', 'estado', 'costo_total',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin'    => 'datetime',
            'costo_total'  => 'decimal:2',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** null = lugar externo (ver columna "lugar"). */
    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    /** Nombre del salón o, si es un lugar externo, el texto escrito. */
    public function lugarTexto(): string
    {
        return $this->salon?->nombre ?? ($this->lugar ?: 'Sin definir');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function scopeActivos(Builder $q): Builder
    {
        return $q->whereIn('estado', self::ESTADOS_ACTIVOS);
    }

    /** "20/12/2026 18:00 a 23:00" (o con fecha de fin si es otro día). */
    public function rangoFechas(): string
    {
        $texto = $this->fecha_inicio->format('d/m/Y H:i');

        if ($this->fecha_fin) {
            $texto .= $this->fecha_fin->isSameDay($this->fecha_inicio)
                ? ' a ' . $this->fecha_fin->format('H:i')
                : ' a ' . $this->fecha_fin->format('d/m/Y H:i');
        }

        return $texto;
    }

    public function etiquetaEstado(): string
    {
        return ucfirst($this->estado);
    }

    /** Clase de Bootstrap para la insignia del estado. */
    public function claseEstado(): string
    {
        return match ($this->estado) {
            self::PENDIENTE  => 'text-bg-warning',
            self::CONFIRMADO => 'text-bg-primary',
            self::FINALIZADO => 'text-bg-secondary',
            self::CANCELADO  => 'text-bg-danger',
            default          => 'text-bg-light',
        };
    }
}
