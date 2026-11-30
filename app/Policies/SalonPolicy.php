<?php

namespace App\Policies;

use App\Models\Rol;
use App\Models\Salon;
use App\Models\User;

/** La gestión de salones es exclusiva del superadministrador. */
class SalonPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->tieneRol(Rol::SUPERADMINISTRADOR);
    }

    public function create(User $usuario): bool
    {
        return $usuario->tieneRol(Rol::SUPERADMINISTRADOR);
    }

    public function update(User $usuario, Salon $salon): bool
    {
        return $usuario->tieneRol(Rol::SUPERADMINISTRADOR);
    }

    public function delete(User $usuario, Salon $salon): bool
    {
        return $usuario->tieneRol(Rol::SUPERADMINISTRADOR);
    }
}
