<?php

namespace App\Interfaces;

use Illuminate\Support\Collection;

/**
 * Todas las métricas reciben $ids = IDs de los usuarios cuyos datos se suman
 * (null = toda la base de datos). Ver User::idsVisibles().
 */
interface IMetricasService
{
    /** Dinero efectivamente cobrado (suma de pagos). */
    public function ingresos(?array $ids): float;

    /** Saldo pendiente (costo - pagado) de los eventos confirmados. */
    public function porCobrar(?array $ids): float;

    public function eventosActivos(?array $ids): int;

    public function clientesRegistrados(?array $ids): int;

    public function proximosEventos(?array $ids, int $limite = 5): Collection;

    /** @return array<int,float> [usuario_id => ingresos de los eventos que creó] */
    public function ingresosPorUsuario(array $ids): array;

    /** @return array<int,int> [usuario_id => cantidad de eventos que creó] */
    public function eventosPorUsuario(array $ids): array;
}
