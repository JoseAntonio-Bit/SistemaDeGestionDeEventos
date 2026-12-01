<?php

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IUsuarioService
{
    /**
     * Superadministrador: todas las cuentas. Administrador: solo los gestores que él dio de alta.
     * $estado: pendiente | activa | desactivada.
     */
    public function listar(User $actor, ?string $buscar, ?string $rol, ?string $estado, int $porPagina = 10): LengthAwarePaginator;

    /** Administradores activos (con cuenta ya activada) a los que se puede asignar un gestor. */
    public function administradoresActivos(): Collection;

    /**
     * Da de alta una cuenta sin contraseña y envía la invitación.
     * Superadministrador: elige rol (administrador o gestor) y, para gestores, el administrador responsable.
     * Administrador: solo gestores, asignados a él.
     *
     * @return array{usuario: User, correo_enviado: bool}
     */
    public function crear(User $actor, array $datos): array;

    /**
     * Cambia nombre, correo (solo si la cuenta sigue pendiente; reenvía la invitación) y,
     * para gestores y solo el superadministrador, el administrador responsable.
     *
     * @return array{usuario: User, correo_enviado: ?bool}  correo_enviado = null si no cambió el correo
     */
    public function actualizar(User $actor, User $objetivo, array $datos): array;

    /**
     * Activa o desactiva una cuenta ya activada. Al desactivar se cierran sus sesiones.
     * Los gestores de un administrador desactivado siguen activos.
     *
     * @return array{gestores_activos: int}
     */
    public function cambiarEstado(User $actor, User $objetivo, bool $activo): array;

    public function reenviarInvitacion(User $actor, User $objetivo): bool;

    /** Elimina una cuenta que nunca se activó (no tiene actividad). */
    public function cancelarInvitacion(User $actor, User $objetivo): void;

    /** Envía un enlace (24 h) para que una cuenta activa cree una nueva contraseña. */
    public function enviarRestablecimiento(User $actor, User $objetivo): bool;
}
