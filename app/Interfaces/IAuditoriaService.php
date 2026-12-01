<?php

namespace App\Interfaces;

use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface IAuditoriaService
{
    /**
     * Agrega un registro a la bitácora. Si no se indica $usuario se usa el de la sesión.
     * Conviene llamarlo dentro de la misma transacción que el cambio, para que ambos se guarden o ninguno.
     * Nunca se guardan contraseñas ni tokens.
     */
    public function registrar(
        string $accion,
        string $descripcion,
        ?string $entidadTipo = null,
        ?int $entidadId = null,
        ?array $antes = null,
        ?array $despues = null,
        ?string $motivo = null,
        ?User $usuario = null,
    ): Bitacora;

    /**
     * @param array{usuario?: int, accion?: string, desde?: string, hasta?: string, buscar?: string} $filtros
     */
    public function listar(array $filtros, int $porPagina = 20): LengthAwarePaginator;

    /** Movimientos de un registro (p. ej. un pago), del más antiguo al más reciente. */
    public function historialDe(string $entidadTipo, int $entidadId): Collection;

    /** Usuarios para el filtro del panel (id y nombre). */
    public function usuariosParaFiltro(): Collection;
}
