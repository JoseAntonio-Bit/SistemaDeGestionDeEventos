<?php

namespace App\Services;

use App\Interfaces\IAuditoriaService;
use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AuditoriaService implements IAuditoriaService
{
    /** Campos que jamás se guardan en la bitácora. */
    private const PROHIBIDOS = ['password', 'remember_token', 'token'];

    public function registrar(
        string $accion,
        string $descripcion,
        ?string $entidadTipo = null,
        ?int $entidadId = null,
        ?array $antes = null,
        ?array $despues = null,
        ?string $motivo = null,
        ?User $usuario = null,
    ): Bitacora {
        $usuario ??= Auth::user();
        $usuario?->loadMissing('rol');
        $peticion = app()->bound('request') ? request() : null;

        return Bitacora::create([
            'user_id'        => $usuario?->id,
            'usuario_nombre' => $usuario?->nombre,
            'usuario_rol'    => $usuario?->rol?->slug,
            'accion'         => $accion,
            'entidad_tipo'   => $entidadTipo,
            'entidad_id'     => $entidadId,
            'descripcion'    => mb_substr($descripcion, 0, 500),
            'antes'          => $this->limpiar($antes),
            'despues'        => $this->limpiar($despues),
            'motivo'         => $motivo !== null ? mb_substr($motivo, 0, 500) : null,
            'ip'             => $peticion?->ip(),
            'user_agent'     => $peticion?->userAgent() ? mb_substr($peticion->userAgent(), 0, 255) : null,
        ]);
    }

    public function listar(array $filtros, int $porPagina = 20): LengthAwarePaginator
    {
        $accion = $filtros['accion'] ?? null;

        return Bitacora::query()
            ->when($filtros['usuario'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($accion && array_key_exists($accion, Bitacora::todasLasAcciones()), fn ($q) => $q->where('accion', $accion))
            ->when($filtros['desde'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v . ' 00:00:00'))
            ->when($filtros['hasta'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v . ' 23:59:59'))
            ->when($filtros['buscar'] ?? null, fn ($q, $v) => $q->where('descripcion', 'like', "%{$v}%"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function historialDe(string $entidadTipo, int $entidadId): Collection
    {
        return Bitacora::query()
            ->where('entidad_tipo', $entidadTipo)
            ->where('entidad_id', $entidadId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function usuariosParaFiltro(): Collection
    {
        return User::query()->orderBy('nombre')->get(['id', 'nombre']);
    }

    private function limpiar(?array $datos): ?array
    {
        if (! $datos) {
            return null;
        }

        $limpio = array_filter(
            $datos,
            fn ($valor, $clave) => ! in_array(mb_strtolower((string) $clave), self::PROHIBIDOS, true),
            ARRAY_FILTER_USE_BOTH
        );

        return $limpio ?: null;
    }
}
