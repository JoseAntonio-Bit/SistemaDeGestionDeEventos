<?php

namespace App\Http\Middlewares;

use App\Models\Rol;

class SoloSuperadministrador extends RolBase
{
    protected function rolPermitido(): string
    {
        return Rol::SUPERADMINISTRADOR;
    }
}
