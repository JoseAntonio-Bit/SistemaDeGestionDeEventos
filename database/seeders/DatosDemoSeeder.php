<?php

namespace Database\Seeders;

use App\Interfaces\IDisponibilidadService;
use App\Models\Cliente;
use App\Models\Evento;
use App\Models\Pago;
use App\Models\Rol;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Datos de ejemplo. Cada administrador y cada gestor tiene 3 clientes y 5 eventos
 * con pagos que respetan el estado (ver más abajo) y SIN choques de salón.
 * Es repetible: usa una semilla fija y limpia antes.
 */
class DatosDemoSeeder extends Seeder
{
    private const NOMBRES   = ['Mariana', 'Luis', 'Fernanda', 'Carlos', 'Sofía', 'Jorge', 'Valeria', 'Ricardo', 'Daniela', 'Alejandro', 'Paola', 'Héctor', 'Regina', 'Emilio', 'Ximena', 'Andrés'];
    private const APELLIDOS = ['García', 'Hernández', 'López', 'Martínez', 'Rodríguez', 'Pérez', 'Sánchez', 'Ramírez', 'Flores', 'Torres', 'Vázquez', 'Castillo'];
    private const TIPOS     = ['Boda', 'XV años', 'Graduación', 'Cumpleaños', 'Evento corporativo', 'Bautizo', 'Aniversario', 'Posada'];
    private const EXTERNOS  = ['Hotel Plaza Central', 'Casa de la Cultura', 'Casa del cliente', 'Jardín del cliente'];
    private const METODOS   = ['efectivo', 'transferencia', 'tarjeta'];

    private Collection $salones;
    private IDisponibilidadService $disponibilidad;

    public function run(): void
    {
        mt_srand(2026);

        $this->salones = Salon::query()->activos()->orderBy('id')->get();
        $this->disponibilidad = app(IDisponibilidadService::class);

        Pago::withoutGlobalScopes()->delete();   // incluye los anulados
        Evento::withTrashed()->forceDelete();
        Cliente::query()->delete();

        $creadores = User::query()
            ->whereHas('rol', fn ($q) => $q->whereIn('slug', [Rol::ADMINISTRADOR, Rol::GESTOR]))
            ->orderBy('id')
            ->get();

        foreach ($creadores as $creador) {
            $clientes = [];
            for ($i = 0; $i < 3; $i++) {
                $nombre = $this->elegir(self::NOMBRES) . ' ' . $this->elegir(self::APELLIDOS) . ' ' . $this->elegir(self::APELLIDOS);
                $clientes[] = Cliente::create([
                    'nombre'     => $nombre,
                    'email'      => Str::slug($nombre, '.') . mt_rand(1, 99) . '@example.com',
                    'telefono'   => '444' . mt_rand(1000000, 9999999),
                    'creado_por' => $creador->id,
                ]);
            }

            for ($i = 0; $i < 5; $i++) {
                $this->crearEvento($creador, $this->elegir($clientes));
            }
        }
    }

    private function crearEvento(User $creador, Cliente $cliente): void
    {
        $desfase = mt_rand(-90, 75);
        $inicio  = now()->addDays($desfase)->setTime(mt_rand(12, 20), 0);
        $fin     = $inicio->copy()->addHours(5);
        $r       = mt_rand(1, 100);

        $estado = match (true) {
            $desfase < 0   => $r <= 15 ? Evento::CANCELADO : ($r <= 75 ? Evento::FINALIZADO : Evento::CONFIRMADO),
            $desfase <= 30 => $r <= 70 ? Evento::CONFIRMADO : Evento::PENDIENTE,
            default        => $r <= 40 ? Evento::CONFIRMADO : Evento::PENDIENTE,
        };

        [$salonId, $lugar] = $this->elegirLugar($estado, $inicio, $fin);

        $tipo  = $this->elegir(self::TIPOS);
        $costo = mt_rand(16, 120) * 500;

        $evento = Evento::create([
            'nombre'       => $tipo . ' de ' . Str::before($cliente->nombre, ' '),
            'descripcion'  => null,
            'cliente_id'   => $cliente->id,
            'salon_id'     => $salonId,
            'creado_por'   => $creador->id,
            'lugar'        => $lugar,
            'fecha_inicio' => $inicio,
            'fecha_fin'    => $fin,
            'estado'       => $estado,
            'costo_total'  => $costo,
        ]);

        // Porcentaje del costo que ya se pagó según el estado:
        //  - finalizado: siempre liquidado
        //  - confirmado: con saldo (si ya pasó la fecha, es un adeudo vencido)
        //  - pendiente: aún sin concretar, sin pagos
        //  - cancelado: a veces conserva un anticipo
        $porcentaje = match ($estado) {
            Evento::FINALIZADO => 100,
            Evento::CONFIRMADO => $desfase < 0 ? mt_rand(40, 90) : (mt_rand(1, 100) <= 15 ? 100 : mt_rand(30, 70)),
            Evento::PENDIENTE  => 0,
            Evento::CANCELADO  => mt_rand(1, 100) <= 40 ? mt_rand(20, 30) : 0,
        };

        $this->registrarPagos($evento, $creador, $costo, $porcentaje, $inicio);
    }

    /**
     * ~75 % de los eventos van en un salón registrado (si está libre); el resto, en un lugar externo.
     * Los cancelados no bloquean, así que no se revisa su disponibilidad.
     *
     * @return array{0: ?int, 1: ?string} [salon_id, lugar]
     */
    private function elegirLugar(string $estado, $inicio, $fin): array
    {
        if ($this->salones->isNotEmpty() && mt_rand(1, 100) <= 75) {
            $desde = mt_rand(0, $this->salones->count() - 1);

            for ($i = 0; $i < $this->salones->count(); $i++) {
                $salon = $this->salones[($desde + $i) % $this->salones->count()];

                if ($estado === Evento::CANCELADO || $this->disponibilidad->conflictos($salon, $inicio, $fin)->isEmpty()) {
                    return [$salon->id, null];
                }
            }
        }

        return [null, $this->elegir(self::EXTERNOS)];
    }

    private function registrarPagos(Evento $evento, User $creador, int $costo, int $porcentaje, $inicio): void
    {
        $total = (int) (round($costo * $porcentaje / 100 / 50) * 50);
        if ($total <= 0) {
            return;
        }

        $limite = $inicio->lessThan(now()) ? $inicio : now();
        $partes = $total > 20000 ? 2 : 1;
        $primero = $partes === 2 ? (int) (round($total / 2 / 50) * 50) : $total;

        $montos = [[$primero, mt_rand(20, 60)]];
        if ($partes === 2) {
            $montos[] = [$total - $primero, mt_rand(0, 15)];
        }

        foreach ($montos as [$monto, $diasAntes]) {
            Pago::create([
                'evento_id'      => $evento->id,
                'registrado_por' => $creador->id,
                'monto'          => $monto,
                'fecha_pago'     => $limite->copy()->subDays($diasAntes),
                'metodo'         => $this->elegir(self::METODOS),
            ]);
        }
    }

    private function elegir(array $lista): mixed
    {
        return $lista[mt_rand(0, count($lista) - 1)];
    }
}
