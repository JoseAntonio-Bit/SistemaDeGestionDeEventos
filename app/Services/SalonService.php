<?php

namespace App\Services;

use App\Interfaces\ISalonService;
use App\Models\Salon;
use Illuminate\Support\Collection;

class SalonService implements ISalonService
{
    public function activos(): Collection
    {
        return Salon::query()->activos()->orderBy('nombre')->get(['id', 'nombre']);
    }
}
