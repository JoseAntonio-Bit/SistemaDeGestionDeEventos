<?php

namespace App\Interfaces;

use App\Models\Salon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface IDisponibilidadService
{
    /**
     * Eventos que chocan con [$inicio, $fin] en el salón, considerando el margen del salón.
     * Bloquean todos los eventos que no estén cancelados (pendiente, confirmado y finalizado).
     * Que uno termine justo cuando empieza otro NO es choque (si el margen es 0).
     */
    public function conflictos(Salon $salon, CarbonInterface $inicio, CarbonInterface $fin, ?int $excluirEventoId = null): Collection;

    /** Eventos del salón que ocupan algún momento del día indicado (sin margen). */
    public function ocupadoEn(Salon $salon, CarbonInterface $dia, ?int $excluirEventoId = null): Collection;
}
