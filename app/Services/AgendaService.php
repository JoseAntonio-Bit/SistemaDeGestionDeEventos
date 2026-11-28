<?php

namespace App\Services;

use App\Interfaces\IAgendaService;
use App\Models\Evento;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AgendaService implements IAgendaService
{
    public function eventosEntre(User $usuario, CarbonInterface $desde, CarbonInterface $hasta, ?int $salonId = null): Collection
    {
        $ids = $usuario->idsVisibles();

        $eventos = Evento::query()
            ->when(
                $salonId,
                fn ($q) => $q->where('salon_id', $salonId),                                   // ocupación del salón: de todos
                fn ($q) => $q->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids)) // vista normal: solo lo mío
            )
            ->where('estado', '!=', Evento::CANCELADO)
            // Se traslapa con el rango: empieza antes de que termine y termina después de que empiece.
            ->where('fecha_inicio', '<=', $hasta->copy()->endOfDay()->toDateTimeString())
            ->whereRaw('COALESCE(fecha_fin, fecha_inicio) >= ?', [$desde->copy()->startOfDay()->toDateTimeString()])
            ->orderBy('fecha_inicio')
            ->get(['id', 'nombre', 'estado', 'creado_por', 'fecha_inicio', 'fecha_fin']);

        return $eventos->map(function ($e) use ($ids) {
            $fila = [
                'inicio' => $e->fecha_inicio->format('Y-m-d H:i'),
                'fin'    => $e->fecha_fin?->format('Y-m-d H:i'),
            ];

            if ($ids === null || in_array($e->creado_por, $ids, true)) {
                return ['id' => $e->id, 'nombre' => $e->nombre, 'estado' => $e->estado] + $fila + ['ocupado' => false];
            }

            return $fila + ['ocupado' => true];   // evento de otro equipo: solo se sabe que el horario está ocupado
        })->values();
    }
}
