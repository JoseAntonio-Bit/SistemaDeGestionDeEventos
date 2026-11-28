<?php

namespace App\Interfaces;

use Illuminate\Support\Collection;

interface ISalonService
{
    /** Salones activos (id y nombre), ordenados por nombre. */
    public function activos(): Collection;
}
