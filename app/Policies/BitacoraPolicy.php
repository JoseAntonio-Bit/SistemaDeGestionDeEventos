<?php

namespace App\Policies;

use App\Models\Rol;
use App\Models\User;

/** El panel de auditoría es exclusivo del superadministrador. */
class BitacoraPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->tieneRol(Rol::SUPERADMINISTRADOR);
    }
}
