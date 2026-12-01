<?php

namespace App\Interfaces;

use App\Models\Evento;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface IPagoService
{
    /** Eventos CONFIRMADOS con saldo pendiente que el usuario puede ver. */
    public function adeudos(User $usuario, ?string $buscar, int $porPagina = 10): LengthAwarePaginator;

    /** Pagos de los eventos que el usuario puede ver, incluidos los anulados. */
    public function historial(User $usuario, ?string $buscar, int $porPagina = 10): LengthAwarePaginator;

    /** @return array{porCobrar: float, cobrado: float} */
    public function resumen(User $usuario): array;

    /**
     * Registra un pago manual. Solo en eventos confirmados.
     * Si el evento queda liquidado y ya ocurrió, pasa a finalizado.
     *
     * @throws \Illuminate\Validation\ValidationException
     * @return array{pago: Pago, saldo: float, liquidado: bool, estado_anterior: string, estado_nuevo: string}
     */
    public function registrar(User $usuario, Evento $evento, array $datos): array;

    /**
     * Corrige un pago. Requiere $datos['motivo']. El total pagado no puede pasar del costo del evento.
     * Si cambia el saldo, el estado del evento se ajusta. Queda en la bitácora con antes y después.
     *
     * @throws \Illuminate\Validation\ValidationException
     * @return array{pago: Pago, monto_anterior: float, saldo: float, liquidado: bool, estado_anterior: string, estado_nuevo: string}
     */
    public function actualizar(User $usuario, Pago $pago, array $datos): array;

    /**
     * Anula un pago (no se borra): deja de contar en ingresos y adeudos y el evento recalcula su saldo y estado.
     *
     * @return array{pago: Pago, monto_anterior: float, saldo: float, liquidado: bool, estado_anterior: string, estado_nuevo: string}
     */
    public function anular(User $usuario, Pago $pago, string $motivo): array;
}
