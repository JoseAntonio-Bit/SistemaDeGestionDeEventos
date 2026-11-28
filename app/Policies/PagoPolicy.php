<?php

namespace App\Policies;

use App\Models\Pago;
use App\Models\User;

/** Un pago se puede modificar si el usuario puede editar el evento al que pertenece. */
class PagoPolicy
{
    public function update(User $usuario, Pago $pago): bool
    {
        $evento = $pago->evento;

        return $evento !== null && $usuario->can('update', $evento);
    }
}
