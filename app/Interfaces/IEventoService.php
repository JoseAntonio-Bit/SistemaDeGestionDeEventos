<?php

namespace App\Interfaces;

use App\Models\Evento;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IEventoService
{
    /** Eventos que el usuario puede ver, filtrados por nombre y estado, paginados. */
    public function listar(User $usuario, ?string $buscar, ?string $estado, int $porPagina = 10): LengthAwarePaginator;

    /** Clientes que el usuario puede elegir al crear o editar un evento. */
    public function clientesDisponibles(User $usuario): Collection;

    /** $datos puede traer cliente_id = 'nuevo' junto con cliente_nombre/email/telefono. */
    public function crear(User $usuario, array $datos): Evento;

    public function actualizar(User $usuario, Evento $evento, array $datos): Evento;

    /** Borrado lógico: el historial y los pagos se conservan. */
    public function eliminar(Evento $evento): void;
}
