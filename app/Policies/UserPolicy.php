<?php

namespace App\Policies;

use App\Models\Rol;
use App\Models\User;

/**
 * - Superadministrador: administra administradores y gestores.
 * - Administrador: administra únicamente los gestores que él dio de alta.
 * - Los superadministradores no se tocan desde la interfaz (se crean por consola).
 * - Nadie puede activar ni desactivar su propia cuenta.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->tieneRol(Rol::SUPERADMINISTRADOR) || $actor->tieneRol(Rol::ADMINISTRADOR);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $objetivo): bool
    {
        return $this->gestiona($actor, $objetivo);
    }

    public function desactivar(User $actor, User $objetivo): bool
    {
        return $this->gestiona($actor, $objetivo) && $actor->id !== $objetivo->id
            && ! $objetivo->estaPendiente() && $objetivo->activo;
    }

    public function activar(User $actor, User $objetivo): bool
    {
        return $this->gestiona($actor, $objetivo) && $actor->id !== $objetivo->id
            && ! $objetivo->estaPendiente() && ! $objetivo->activo;
    }

    public function reenviarInvitacion(User $actor, User $objetivo): bool
    {
        return $this->gestiona($actor, $objetivo) && $objetivo->estaPendiente();
    }

    public function cancelarInvitacion(User $actor, User $objetivo): bool
    {
        return $this->reenviarInvitacion($actor, $objetivo);
    }

    public function restablecer(User $actor, User $objetivo): bool
    {
        return $this->gestiona($actor, $objetivo) && $actor->id !== $objetivo->id
            && ! $objetivo->estaPendiente() && $objetivo->activo;
    }

    private function gestiona(User $actor, User $objetivo): bool
    {
        if ($objetivo->tieneRol(Rol::SUPERADMINISTRADOR)) {
            return false;
        }
        if ($actor->tieneRol(Rol::SUPERADMINISTRADOR)) {
            return true;
        }

        return $actor->tieneRol(Rol::ADMINISTRADOR)
            && $objetivo->tieneRol(Rol::GESTOR)
            && $objetivo->creado_por === $actor->id;
    }
}
