<?php

namespace App\Http\Middlewares;

use App\Models\Rol;

class SoloAdministrador extends RolBase
{
    protected function rolPermitido(): string
    {
        return Rol::ADMINISTRADOR;
    }
}
