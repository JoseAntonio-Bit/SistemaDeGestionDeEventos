<?php

namespace App\Services;

use App\Interfaces\IAgendaService;
use App\Models\Evento;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AgendaService implements IAgendaService
{
    public function eventosEntre(User $usuario, CarbonInterface $desde, CarbonInterface $hasta): Collection
    {
        $ids = $usuario->idsVisibles();

        return Evento::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
            ->where('estado', '!=', Evento::CANCELADO)
            // Se traslapa con el rango: empieza antes de que termine y termina después de que empiece.
            ->where('fecha_inicio', '<=', $hasta->copy()->endOfDay()->toDateTimeString())
            ->whereRaw('COALESCE(fecha_fin, fecha_inicio) >= ?', [$desde->copy()->startOfDay()->toDateTimeString()])
            ->orderBy('fecha_inicio')
            ->get(['id', 'nombre', 'estado', 'fecha_inicio', 'fecha_fin']);
    }
}
