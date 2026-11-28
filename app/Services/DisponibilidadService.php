<?php

namespace App\Services;

use App\Interfaces\IDisponibilidadService;
use App\Models\Evento;
use App\Models\Salon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DisponibilidadService implements IDisponibilidadService
{
    public function conflictos(Salon $salon, CarbonInterface $inicio, CarbonInterface $fin, ?int $excluirEventoId = null): Collection
    {
        $margen = (int) $salon->margen_minutos;

        // Hay choque si el evento existente empieza antes de que termine el nuevo (+ margen)
        // y termina después de que empiece el nuevo (- margen).
        return Evento::query()
            ->where('salon_id', $salon->id)
            ->where('estado', '!=', Evento::CANCELADO)
            ->when($excluirEventoId, fn ($q) => $q->where('id', '!=', $excluirEventoId))
            ->where('fecha_inicio', '<', $fin->copy()->addMinutes($margen)->toDateTimeString())
            ->whereRaw('COALESCE(fecha_fin, fecha_inicio) > ?', [$inicio->copy()->subMinutes($margen)->toDateTimeString()])
            ->orderBy('fecha_inicio')
            ->get(['id', 'nombre', 'creado_por', 'fecha_inicio', 'fecha_fin', 'salon_id']);
    }

    public function ocupadoEn(Salon $salon, CarbonInterface $dia, ?int $excluirEventoId = null): Collection
    {
        return Evento::query()
            ->where('salon_id', $salon->id)
            ->where('estado', '!=', Evento::CANCELADO)
            ->when($excluirEventoId, fn ($q) => $q->where('id', '!=', $excluirEventoId))
            ->where('fecha_inicio', '<', $dia->copy()->endOfDay()->toDateTimeString())
            ->whereRaw('COALESCE(fecha_fin, fecha_inicio) > ?', [$dia->copy()->startOfDay()->toDateTimeString()])
            ->orderBy('fecha_inicio')
            ->get(['id', 'fecha_inicio', 'fecha_fin']);
    }
}
