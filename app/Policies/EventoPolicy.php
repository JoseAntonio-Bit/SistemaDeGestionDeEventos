<?php

namespace App\Policies;

use App\Models\Evento;
use App\Models\Rol;
use App\Models\User;

/**
 * - Todos los roles: ver, crear y editar los eventos que pueden ver.
 * - Solo superadministrador y administrador: eliminar.
 * - Todos los roles: registrar pagos de los eventos que pueden ver.
 * "Pueden ver" = User::idsVisibles() (propios y, para el administrador, los de sus gestores).
 */
class EventoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return true;
    }

    public function update(User $usuario, Evento $evento): bool
    {
        return $this->visible($usuario, $evento);
    }

    /**
     * Sin evento: ¿este rol puede eliminar eventos en general? (Gate::allows('delete', Evento::class);
     * Laravel no pasa la clase al método.) Con evento: además debe poder verlo.
     */
    public function delete(User $usuario, ?Evento $evento = null): bool
    {
        if ($usuario->tieneRol(Rol::GESTOR)) {
            return false;
        }

        return $evento === null || $this->visible($usuario, $evento);
    }

    /** Registrar pagos de un evento: cualquier rol, mientras pueda ver ese evento. */
    public function registrarPago(User $usuario, Evento $evento): bool
    {
        return $this->visible($usuario, $evento);
    }

    private function visible(User $usuario, Evento $evento): bool
    {
        $ids = $usuario->idsVisibles();

        return $ids === null || in_array($evento->creado_por, $ids, true);
    }
}
