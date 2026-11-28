<?php

namespace App\Interfaces;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface IAgendaService
{
    /**
     * Filas listas para el calendario, ordenadas por inicio; no incluye eventos cancelados.
     *
     * - Sin $salonId: solo los eventos que el usuario puede ver.
     * - Con $salonId: todos los eventos de ese salón. Los que el usuario NO puede ver se devuelven
     *   como bloques "ocupado" con solo inicio y fin (sin id, nombre ni estado).
     *
     * @return Collection<int, array{id?: int, nombre?: string, estado?: string, inicio: string, fin: ?string, ocupado: bool}>
     */
    public function eventosEntre(User $usuario, CarbonInterface $desde, CarbonInterface $hasta, ?int $salonId = null): Collection;
}
