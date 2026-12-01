<?php

namespace App\Services;

use App\Interfaces\IAuditoriaService;
use App\Interfaces\IMetricasService;
use App\Interfaces\IPagoService;
use App\Models\Bitacora;
use App\Models\Evento;
use App\Models\Pago;
use App\Models\Scopes\PagoVigenteScope;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PagoService implements IPagoService
{
    public function __construct(
        private readonly IMetricasService $metricas,
        private readonly IAuditoriaService $auditoria,
    ) {
    }

    public function adeudos(User $usuario, ?string $buscar, int $porPagina = 10): LengthAwarePaginator
    {
        $ids = $usuario->idsVisibles();

        return Evento::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
            ->where('estado', Evento::CONFIRMADO)   // pendiente = aún sin concretar; finalizado = ya cerrado
            // OJO: este SQL es manual, así que el filtro de pagos anulados se pone aquí a mano.
            ->whereRaw('eventos.costo_total > COALESCE((SELECT SUM(p.monto) FROM pagos p WHERE p.evento_id = eventos.id AND p.anulado_at IS NULL), 0)')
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
            ->withoutGlobalScope(PagoVigenteScope::class)   // aquí sí se listan los anulados
            ->whereHas('evento', function ($q) use ($ids, $buscar) {
                $q->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
                  ->when($buscar, fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"));
            })
            ->with([
                'evento' => fn ($q) => $q
                    ->select('id', 'nombre', 'cliente_id', 'costo_total', 'fecha_inicio', 'fecha_fin', 'estado')
                    ->withSum('pagos', 'monto'),                 // "pagado" sin contar anulados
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

            $this->auditoria->registrar(
                accion: 'pago.registrado',
                descripcion: 'Pago de $' . number_format($monto / 100, 2) . " registrado en «{$evento->nombre}»",
                entidadTipo: 'pago',
                entidadId: $pago->id,
                despues: $this->datosPago($pago),
                usuario: $usuario,
            );

            $nuevoSaldo     = $saldo - $monto;
            $estadoAnterior = $evento->estado;
            $this->sincronizarEstado($evento, $nuevoSaldo, $usuario, 'por el registro de un pago');

            return $this->resultado($pago, null, $nuevoSaldo, $estadoAnterior, $evento);
        });
    }

    public function actualizar(User $usuario, Pago $pago, array $datos): array
    {
        return DB::transaction(function () use ($usuario, $pago, $datos) {
            $pago   = Pago::query()->lockForUpdate()->findOrFail($pago->id);
            $evento = Evento::query()->lockForUpdate()->findOrFail($pago->evento_id);

            $antes         = $this->datosPago($pago);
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

            [$cambiosAntes, $cambiosDespues] = Bitacora::diferencias($antes, $this->datosPago($pago->refresh()));

            if ($cambiosDespues) {
                $this->auditoria->registrar(
                    accion: 'pago.modificado',
                    descripcion: "Pago modificado en «{$evento->nombre}»",
                    entidadTipo: 'pago',
                    entidadId: $pago->id,
                    antes: $cambiosAntes,
                    despues: $cambiosDespues,
                    motivo: $datos['motivo'] ?? null,
                    usuario: $usuario,
                );
            }

            $nuevoSaldo     = $maximo - $monto;
            $estadoAnterior = $evento->estado;
            $this->sincronizarEstado($evento, $nuevoSaldo, $usuario, 'por la corrección de un pago');

            return $this->resultado($pago, $montoAnterior, $nuevoSaldo, $estadoAnterior, $evento);
        });
    }

    public function anular(User $usuario, Pago $pago, string $motivo): array
    {
        return DB::transaction(function () use ($usuario, $pago, $motivo) {
            $pago   = Pago::query()->lockForUpdate()->findOrFail($pago->id);   // si ya estaba anulado, no aparece (404)
            $evento = Evento::query()->lockForUpdate()->findOrFail($pago->evento_id);

            $antes         = $this->datosPago($pago);
            $montoAnterior = (float) $pago->monto;

            $pago->forceFill([
                'anulado_at'       => now(),
                'anulado_por'      => $usuario->id,
                'motivo_anulacion' => $motivo,
            ])->save();

            $this->auditoria->registrar(
                accion: 'pago.anulado',
                descripcion: 'Pago de $' . number_format($montoAnterior, 2) . " anulado en «{$evento->nombre}»",
                entidadTipo: 'pago',
                entidadId: $pago->id,
                antes: $antes,
                motivo: $motivo,
                usuario: $usuario,
            );

            // Con el pago ya anulado, la suma de pagos vigentes (filtro global) ya no lo incluye.
            $nuevoSaldo     = $this->centavos($evento->costo_total) - $this->centavos($evento->pagos()->sum('monto'));
            $estadoAnterior = $evento->estado;
            $this->sincronizarEstado($evento, $nuevoSaldo, $usuario, 'por la anulación de un pago');

            return $this->resultado($pago, $montoAnterior, $nuevoSaldo, $estadoAnterior, $evento);
        });
    }

    private function resultado(Pago $pago, ?float $montoAnterior, int $saldo, string $estadoAnterior, Evento $evento): array
    {
        return [
            'pago'            => $pago,
            'monto_anterior'  => $montoAnterior ?? (float) $pago->monto,
            'saldo'           => $saldo / 100,
            'liquidado'       => $saldo <= 0,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo'    => $evento->estado,
        ];
    }

    /** Datos del pago tal como se guardan en la bitácora. */
    private function datosPago(Pago $pago): array
    {
        return [
            'monto'      => (string) $pago->monto,
            'metodo'     => $pago->metodo,
            'fecha_pago' => $pago->fecha_pago?->format('d/m/Y'),
            'referencia' => $pago->referencia,
            'notas'      => $pago->notas,
        ];
    }

    /**
     * Mantiene el estado coherente con el saldo y deja constancia en la bitácora si cambia:
     *  - confirmado, sin saldo y ya ocurrió  -> finalizado
     *  - finalizado pero con saldo (por una corrección o anulación) -> vuelve a confirmado
     * Los eventos pendientes o cancelados no se tocan.
     */
    private function sincronizarEstado(Evento $evento, int $saldo, User $usuario, string $causa): void
    {
        if ($saldo <= 0 && $evento->estado === Evento::CONFIRMADO && $evento->fecha_inicio->lessThanOrEqualTo(now())) {
            $evento->estado = Evento::FINALIZADO;
        } elseif ($saldo > 0 && $evento->estado === Evento::FINALIZADO) {
            $evento->estado = Evento::CONFIRMADO;
        }

        if (! $evento->isDirty('estado')) {
            return;
        }

        $anterior = $evento->getOriginal('estado');
        $evento->save();

        $this->auditoria->registrar(
            accion: 'evento.estado_actualizado',
            descripcion: "El estado de «{$evento->nombre}» cambió de {$anterior} a {$evento->estado} {$causa}",
            entidadTipo: 'evento',
            entidadId: $evento->id,
            antes: ['estado' => $anterior],
            despues: ['estado' => $evento->estado],
            usuario: $usuario,
        );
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
