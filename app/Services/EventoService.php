<?php

namespace App\Services;

use App\Interfaces\IAuditoriaService;
use App\Interfaces\IDisponibilidadService;
use App\Interfaces\IEventoService;
use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Evento;
use App\Models\Salon;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventoService implements IEventoService
{
    public function __construct(
        private readonly IDisponibilidadService $disponibilidad,
        private readonly IAuditoriaService $auditoria,
    ) {
    }

    public function listar(User $usuario, ?string $buscar, ?string $estado, int $porPagina = 10): LengthAwarePaginator
    {
        $ids = $usuario->idsVisibles();

        return Evento::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('creado_por', $ids))
            ->when($buscar, fn ($q) => $q->where('nombre', 'like', "%{$buscar}%"))
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->with(['cliente:id,nombre', 'creador:id,nombre', 'salon:id,nombre'])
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
            $campos = $this->camposDelEvento($datos);

            $this->verificarDisponibilidad($usuario, $campos, null);

            $evento = Evento::create([
                ...$campos,
                'cliente_id' => $this->resolverCliente($usuario, $datos),
                'creado_por' => $usuario->id,
            ]);

            $this->auditoria->registrar(
                accion: 'evento.creado',
                descripcion: "Evento «{$evento->nombre}» creado",
                entidadTipo: 'evento',
                entidadId: $evento->id,
                despues: $this->instantanea($evento),
                usuario: $usuario,
            );

            return $evento;
        });
    }

    public function actualizar(User $usuario, Evento $evento, array $datos): Evento
    {
        return DB::transaction(function () use ($usuario, $evento, $datos) {
            $antes = $this->instantanea($evento);

            $evento->fill($this->camposDelEvento($datos));

            // Solo se revisa el choque si cambió algo que afecta la agenda (o si se reactiva un evento cancelado);
            // así no se bloquea una edición cualquiera (p. ej. del costo) por un choque que ya existía.
            $cambioAgenda = $evento->isDirty(['salon_id', 'fecha_inicio', 'fecha_fin'])
                || ($evento->getOriginal('estado') === Evento::CANCELADO && $evento->estado !== Evento::CANCELADO);

            if ($cambioAgenda) {
                $this->verificarDisponibilidad($usuario, $evento->only(['salon_id', 'fecha_inicio', 'fecha_fin', 'estado']), $evento);
            }

            $evento->cliente_id = $this->resolverCliente($usuario, $datos);
            $evento->save();

            $evento->unsetRelation('cliente')->unsetRelation('salon');
            [$cambiosAntes, $cambiosDespues] = Bitacora::diferencias($antes, $this->instantanea($evento));

            if ($cambiosDespues) {
                $this->auditoria->registrar(
                    accion: 'evento.modificado',
                    descripcion: "Evento «{$evento->nombre}» modificado",
                    entidadTipo: 'evento',
                    entidadId: $evento->id,
                    antes: $cambiosAntes,
                    despues: $cambiosDespues,
                    usuario: $usuario,
                );
            }

            return $evento;
        });
    }

    public function eliminar(Evento $evento): void
    {
        DB::transaction(function () use ($evento) {
            $this->auditoria->registrar(
                accion: 'evento.eliminado',
                descripcion: "Evento «{$evento->nombre}» eliminado",
                entidadTipo: 'evento',
                entidadId: $evento->id,
                antes: $this->instantanea($evento),
            );

            $evento->delete();
        });
    }

    /** Datos del evento tal como se guardan en la bitácora (con nombres, no ids). */
    private function instantanea(Evento $evento): array
    {
        $evento->loadMissing(['cliente:id,nombre', 'salon:id,nombre']);

        return [
            'nombre'      => $evento->nombre,
            'cliente'     => $evento->cliente?->nombre,
            'lugar'       => $evento->salon ? $evento->salon->nombre : 'Externo: ' . ($evento->lugar ?: 'sin definir'),
            'inicio'      => $evento->fecha_inicio?->format('d/m/Y H:i'),
            'fin'         => $evento->fecha_fin?->format('d/m/Y H:i'),
            'estado'      => $evento->estado,
            'costo_total' => (string) $evento->costo_total,
            'descripcion' => $evento->descripcion,
        ];
    }

    private function camposDelEvento(array $datos): array
    {
        $esSalon = $datos['salon_id'] !== 'externo';

        return [
            'nombre'       => $datos['nombre'],
            'descripcion'  => $datos['descripcion'] ?? null,
            'salon_id'     => $esSalon ? (int) $datos['salon_id'] : null,
            'lugar'        => $esSalon ? null : $datos['lugar'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin'    => $datos['fecha_fin'],
            'estado'       => $datos['estado'],
            'costo_total'  => $datos['costo_total'],
        ];
    }

    /**
     * Rechaza el evento si el salón ya está ocupado en ese horario.
     * Los eventos de lugar externo y los cancelados no se validan.
     * Se bloquea la fila del salón dentro de la transacción para que dos altas simultáneas no se pisen.
     */
    private function verificarDisponibilidad(User $usuario, array $campos, ?Evento $actual): void
    {
        if (empty($campos['salon_id']) || $campos['estado'] === Evento::CANCELADO) {
            return;
        }

        $salon = Salon::query()->lockForUpdate()->findOrFail($campos['salon_id']);

        $choques = $this->disponibilidad->conflictos(
            $salon,
            Carbon::parse($campos['fecha_inicio']),
            Carbon::parse($campos['fecha_fin']),
            $actual?->id,
        );

        if ($choques->isNotEmpty()) {
            throw ValidationException::withMessages(['salon_id' => $this->mensajeChoque($usuario, $salon, $choques)]);
        }
    }

    /** El nombre del evento que choca solo se muestra si el usuario puede verlo. */
    private function mensajeChoque(User $usuario, Salon $salon, Collection $choques): string
    {
        $ids     = $usuario->idsVisibles();
        $primero = $choques->first();
        $visible = $ids === null || in_array($primero->creado_por, $ids, true);

        $mensaje = "El salón «{$salon->nombre}» ya está ocupado ({$primero->rangoFechas()}) por "
            . ($visible ? "«{$primero->nombre}»" : 'otro evento') . '.';

        if ($choques->count() > 1) {
            $mensaje .= ' Hay ' . $choques->count() . ' eventos que se empalman en ese horario.';
        }
        if ($salon->margen_minutos > 0) {
            $mensaje .= " Se requieren {$salon->margen_minutos} min de margen entre eventos.";
        }

        return $mensaje;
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
