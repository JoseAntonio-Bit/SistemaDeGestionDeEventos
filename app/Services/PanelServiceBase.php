<?php

namespace App\Services;

use App\Interfaces\IMetricasService;
use App\Interfaces\IPanelService;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Arma los datos del panel. Las métricas se calculan con los IDs que el usuario
 * puede ver (User::idsVisibles), así que el mismo código sirve para los 3 roles.
 * Cada rol agrega su menú, sus botones, sus detalles y su desglose.
 */
abstract class PanelServiceBase implements IPanelService
{
    public function __construct(protected IMetricasService $metricas)
    {
    }

    abstract protected function titulo(): string;

    /** Enlaces extra del menú, además de los de gestión. */
    protected function menuExtra(): array
    {
        return [];
    }

    /** Botones del encabezado, además de "Nuevo evento". */
    protected function acciones(): array
    {
        return [];
    }

    /** Líneas pequeñas bajo el valor de una tarjeta. Clave = ingresos|porCobrar|activos|clientes. */
    protected function detalles(User $usuario, ?array $ids): array
    {
        return [];
    }

    /** Tabla de desglose (o null si el rol no la tiene). */
    protected function desglose(User $usuario, ?array $ids): ?array
    {
        return null;
    }

    protected function moneda(float $valor): string
    {
        return '$' . number_format($valor, 2);
    }

    public function obtenerResumen(): array
    {
        $usuario = Auth::user()->loadMissing('rol');
        $ids = $usuario->idsVisibles();
        $detalles = $this->detalles($usuario, $ids);

        return [
            'tituloPanel' => $this->titulo(),
            'usuario'     => $usuario,
            'menuGestion' => [
                ['etiqueta' => 'Resumen General', 'href' => '#', 'activo' => true],
                ['etiqueta' => 'Eventos',         'href' => '#', 'activo' => false],
                ['etiqueta' => 'Pagos y Adeudos', 'href' => '#', 'activo' => false],
                ['etiqueta' => 'Agenda',          'href' => '#', 'activo' => false],
            ],
            'menuExtra'   => $this->menuExtra(),
            'acciones'    => array_merge($this->acciones(), [
                ['etiqueta' => 'Nuevo evento', 'href' => '#', 'principal' => true],
            ]),
            'tarjetas'    => [
                ['titulo' => 'Ingresos',             'valor' => $this->moneda($this->metricas->ingresos($ids)),
                 'detalle' => $detalles['ingresos'] ?? []],
                ['titulo' => 'Por cobrar',           'valor' => $this->moneda($this->metricas->porCobrar($ids)),
                 'detalle' => $detalles['porCobrar'] ?? []],
                ['titulo' => 'Eventos activos',      'valor' => number_format($this->metricas->eventosActivos($ids)),
                 'detalle' => $detalles['activos'] ?? []],
                ['titulo' => 'Clientes registrados', 'valor' => number_format($this->metricas->clientesRegistrados($ids)),
                 'detalle' => $detalles['clientes'] ?? []],
            ],
            'desglose'    => $this->desglose($usuario, $ids),
            'proximos'    => $this->metricas->proximosEventos($ids),
            'verResponsable' => ! $usuario->tieneRol(Rol::GESTOR),
        ];
    }
}
