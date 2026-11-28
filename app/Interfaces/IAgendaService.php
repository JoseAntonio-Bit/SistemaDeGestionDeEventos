<?php

namespace App\Interfaces;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface IAgendaService
{
    /**
     * Eventos visibles para el usuario que se traslapan con el rango [$desde, $hasta].
     * No incluye los cancelados (liberan la fecha). Ordenados por inicio.
     */
    public function eventosEntre(User $usuario, CarbonInterface $desde, CarbonInterface $hasta): Collection;
}
