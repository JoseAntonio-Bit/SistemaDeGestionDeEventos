<?php

namespace App\Services;

use App\Interfaces\IMetricasService;
use App\Models\Cliente;
use App\Models\Evento;
use App\Models\Pago;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MetricasService implements IMetricasService
{
    /** Eventos (sin los borrados) creados por los usuarios indicados. */
    private function eventos(?array $ids): Builder
    {
        return Evento::query()->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids));
    }

    public function ingresos(?array $ids): float
    {
        return (float) Pago::query()
            ->whereIn('evento_id', $this->eventos($ids)->select('id'))
            ->sum('monto');
    }

    public function porCobrar(?array $ids): float
    {
        $pagado = Pago::query()
            ->selectRaw('COALESCE(SUM(monto), 0)')
            ->whereColumn('pagos.evento_id', 'eventos.id');

        $porEvento = $this->eventos($ids)
            ->where('estado', Evento::CONFIRMADO)   // misma regla que la lista de adeudos
            ->select('eventos.id', 'eventos.costo_total')
            ->selectSub($pagado, 'pagado');

        return (float) DB::query()
            ->fromSub($porEvento, 'e')
            ->selectRaw('COALESCE(SUM(CASE WHEN costo_total > pagado THEN costo_total - pagado ELSE 0 END), 0) AS total')
            ->value('total');
    }

    public function eventosActivos(?array $ids): int
    {
        return $this->eventos($ids)->activos()->count();
    }

    public function clientesRegistrados(?array $ids): int
    {
        return Cliente::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
            ->count();
    }

    public function proximosEventos(?array $ids, int $limite = 5): Collection
    {
        return $this->eventos($ids)
            ->activos()
            ->where('fecha_inicio', '>=', now())
            ->with(['cliente:id,nombre', 'creador:id,nombre'])
            ->orderBy('fecha_inicio')
            ->limit($limite)
            ->get();
    }

    public function ingresosPorUsuario(array $ids): array
    {
        return Pago::query()
            ->join('eventos', 'eventos.id', '=', 'pagos.evento_id')
            ->whereNull('eventos.deleted_at')
            ->whereIn('eventos.creado_por', $ids)
            ->groupBy('eventos.creado_por')
            ->selectRaw('eventos.creado_por AS uid, SUM(pagos.monto) AS total')
            ->pluck('total', 'uid')
            ->map(fn ($v) => (float) $v)
            ->all();
    }

    public function eventosPorUsuario(array $ids): array
    {
        return Evento::query()
            ->whereIn('creado_por', $ids)
            ->groupBy('creado_por')
            ->selectRaw('creado_por AS uid, COUNT(*) AS total')
            ->pluck('total', 'uid')
            ->map(fn ($v) => (int) $v)
            ->all();
    }
}
