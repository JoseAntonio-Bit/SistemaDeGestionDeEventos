<?php

namespace App\Policies;

use App\Models\Pago;
use App\Models\Rol;
use App\Models\User;

/**
 * - Modificar y ver el historial de un pago: cualquier rol que pueda editar su evento.
 * - Anular un pago: solo superadministrador y administrador.
 */
class PagoPolicy
{
    public function update(User $usuario, Pago $pago): bool
    {
        $evento = $pago->evento;

        return $evento !== null && $usuario->can('update', $evento);
    }

    public function historial(User $usuario, Pago $pago): bool
    {
        return $this->update($usuario, $pago);
    }

    public function anular(User $usuario, Pago $pago): bool
    {
        return ! $usuario->tieneRol(Rol::GESTOR) && $this->update($usuario, $pago);
    }
}
