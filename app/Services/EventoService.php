<?php

namespace App\Services;

use App\Interfaces\IEventoService;
use App\Models\Cliente;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EventoService implements IEventoService
{
    public function listar(User $usuario, ?string $buscar, ?string $estado, int $porPagina = 10): LengthAwarePaginator
    {
        $ids = $usuario->idsVisibles();

        return Evento::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
            ->when($buscar, fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"))
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->with(['cliente:id,nombre', 'creador:id,nombre'])
            ->withSum('pagos', 'monto')
            ->orderByDesc('fecha_inicio')
            ->paginate($porPagina)
            ->withQueryString();
    }

    public function clientesDisponibles(User $usuario): Collection
    {
        $ids = $usuario->idsVisibles();

        return Cliente::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
            ->orderBy('nombre')
            ->get(['id', 'nombre']);
    }

    public function crear(User $usuario, array $datos): Evento
    {
        return DB::transaction(function () use ($usuario, $datos) {
            return Evento::create([
                ...$this->camposDelEvento($datos),
                'cliente_id' => $this->resolverCliente($usuario, $datos),
                'creado_por' => $usuario->id,
            ]);
        });
    }

    public function actualizar(User $usuario, Evento $evento, array $datos): Evento
    {
        return DB::transaction(function () use ($usuario, $evento, $datos) {
            $evento->update([
                ...$this->camposDelEvento($datos),
                'cliente_id' => $this->resolverCliente($usuario, $datos),
            ]);

            return $evento;
        });
    }

    public function eliminar(Evento $evento): void
    {
        $evento->delete();
    }

    private function camposDelEvento(array $datos): array
    {
        return [
            'nombre'       => $datos['nombre'],
            'descripcion'  => $datos['descripcion'] ?? null,
            'lugar'        => $datos['lugar'] ?? null,
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin'    => $datos['fecha_fin'] ?? null,
            'estado'       => $datos['estado'],
            'costo_total'  => $datos['costo_total'],
        ];
    }

    /** Devuelve el id del cliente elegido o crea uno nuevo si se pidió "nuevo". */
    private function resolverCliente(User $usuario, array $datos): int
    {
        if ($datos['cliente_id'] !== 'nuevo') {
            return (int) $datos['cliente_id'];
        }

        return Cliente::create([
            'nombre'     => $datos['cliente_nombre'],
            'email'      => $datos['cliente_email'] ?? null,
            'telefono'   => $datos['cliente_telefono'] ?? null,
            'creado_por' => $usuario->id,
        ])->id;
    }
}
