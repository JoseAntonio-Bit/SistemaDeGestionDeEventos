<?php

namespace App\Http\Middlewares;

use App\Models\Rol;

class SoloGestor extends RolBase
{
    protected function rolPermitido(): string
    {
        return Rol::GESTOR;
    }
}
