<?php

namespace App\Services;

use App\Interfaces\IMetricasService;
use App\Interfaces\IPagoService;
use App\Models\Evento;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PagoService implements IPagoService
{
    public function __construct(private readonly IMetricasService $metricas)
    {
    }

    public function adeudos(User $usuario, ?string $buscar, int $porPagina = 10): LengthAwarePaginator
    {
        $ids = $usuario->idsVisibles();

        return Evento::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
            ->where('estado', Evento::CONFIRMADO)   // pendiente = aún sin concretar; finalizado = ya cerrado
            ->whereRaw('eventos.costo_total > COALESCE((SELECT SUM(p.monto) FROM pagos p WHERE p.evento_id = eventos.id), 0)')
            ->when($buscar, fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"))
            ->with(['cliente:id,nombre', 'creador:id,nombre'])
            ->withSum('pagos', 'monto')
            ->orderBy('fecha_inicio')          // los más próximos (o ya vencidos) primero
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function historial(User $usuario, ?string $buscar, int $porPagina = 10): LengthAwarePaginator
    {
        $ids = $usuario->idsVisibles();

        return Pago::query()
            ->whereHas('evento', function ($q) use ($ids, $buscar) {
                $q->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
                  ->when($buscar, fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"));
            })
            ->with([
                'evento' => fn ($q) => $q
                    ->select('id', 'nombre', 'cliente_id', 'costo_total', 'fecha_inicio', 'fecha_fin', 'estado')
                    ->withSum('pagos', 'monto'),
                'evento.cliente:id,nombre',
                'registrador:id,nombre',
            ])
            ->orderByDesc('fecha_pago')
            ->orderByDesc('id')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function resumen(User $usuario): array
    {
        $ids = $usuario->idsVisibles();

        return [
            'porCobrar' => $this->metricas->porCobrar($ids),
            'cobrado'   => $this->metricas->ingresos($ids),
        ];
    }

    public function registrar(User $usuario, Evento $evento, array $datos): array
    {
        return DB::transaction(function () use ($usuario, $evento, $datos) {
            // Se vuelve a leer dentro de la transacción para calcular el saldo con datos frescos.
            $evento = Evento::query()->lockForUpdate()->findOrFail($evento->id);

            if ($evento->estado !== Evento::CONFIRMADO) {
                $this->rechazar(match ($evento->estado) {
                    Evento::CANCELADO  => 'No se pueden registrar pagos en un evento cancelado.',
                    Evento::PENDIENTE  => 'Confirma el evento con el cliente antes de registrar pagos.',
                    default            => 'Este evento ya está finalizado.',
                });
            }

            $saldo = $this->centavos($evento->costo_total) - $this->centavos($evento->pagos()->sum('monto'));
            $monto = $this->centavos($datos['monto']);

            if ($saldo <= 0) {
                $this->rechazar('Este evento ya está liquidado.');
            }
            if ($monto > $saldo) {
                $this->rechazar('El pago es mayor al saldo pendiente ($' . number_format($saldo / 100, 2) . ').');
            }

            $pago = Pago::create([
                'evento_id'      => $evento->id,
                'registrado_por' => $usuario->id,
                'monto'          => $monto / 100,
                'fecha_pago'     => $datos['fecha_pago'],
                'metodo'         => $datos['metodo'],
                'referencia'     => $datos['referencia'] ?? null,
                'notas'          => $datos['notas'] ?? null,
            ]);

            $nuevoSaldo     = $saldo - $monto;
            $estadoAnterior = $evento->estado;
            $this->sincronizarEstado($evento, $nuevoSaldo);

            return [
                'pago'            => $pago,
                'saldo'           => $nuevoSaldo / 100,
                'liquidado'       => $nuevoSaldo === 0,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo'    => $evento->estado,
            ];
        });
    }

    public function actualizar(User $usuario, Pago $pago, array $datos): array
    {
        return DB::transaction(function () use ($pago, $datos) {
            $pago   = Pago::query()->lockForUpdate()->findOrFail($pago->id);
            $evento = Evento::query()->lockForUpdate()->findOrFail($pago->evento_id);

            $montoAnterior = (float) $pago->monto;
            $otrosPagos    = $this->centavos($evento->pagos()->sum('monto')) - $this->centavos($pago->monto);
            $maximo        = $this->centavos($evento->costo_total) - $otrosPagos;
            $monto         = $this->centavos($datos['monto']);

            if ($monto > $maximo) {
                $this->rechazar(
                    'El monto no puede ser mayor a $' . number_format(max($maximo, 0) / 100, 2)
                    . ' (el costo del evento menos los otros pagos).'
                );
            }

            $pago->update([
                'monto'      => $monto / 100,
                'fecha_pago' => $datos['fecha_pago'],
                'metodo'     => $datos['metodo'],
                'referencia' => $datos['referencia'] ?? null,
                'notas'      => $datos['notas'] ?? null,
            ]);

            $nuevoSaldo     = $maximo - $monto;
            $estadoAnterior = $evento->estado;
            $this->sincronizarEstado($evento, $nuevoSaldo);

            return [
                'pago'            => $pago,
                'monto_anterior'  => $montoAnterior,
                'saldo'           => $nuevoSaldo / 100,
                'liquidado'       => $nuevoSaldo === 0,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo'    => $evento->estado,
            ];
        });
    }

    /**
     * Mantiene el estado coherente con el saldo:
     *  - confirmado, sin saldo y ya ocurrió  -> finalizado
     *  - finalizado pero con saldo (por una corrección) -> vuelve a confirmado
     * Los eventos pendientes o cancelados no se tocan.
     */
    private function sincronizarEstado(Evento $evento, int $saldo): void
    {
        if ($saldo <= 0 && $evento->estado === Evento::CONFIRMADO && $evento->fecha_inicio->lessThanOrEqualTo(now())) {
            $evento->estado = Evento::FINALIZADO;
        } elseif ($saldo > 0 && $evento->estado === Evento::FINALIZADO) {
            $evento->estado = Evento::CONFIRMADO;
        }

        if ($evento->isDirty('estado')) {
            $evento->save();
        }
    }

    /** Trabaja con enteros (centavos) para evitar errores de redondeo con decimales. */
    private function centavos(mixed $valor): int
    {
        return (int) round(((float) $valor) * 100);
    }

    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['monto' => $mensaje]);
    }
}
