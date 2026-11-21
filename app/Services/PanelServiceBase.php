<?php

namespace App\Services;

use App\Interfaces\IPanelService;
use Illuminate\Support\Facades\Auth;

/**
 * Datos comunes del panel. Cada rol agrega su menú y sus botones.
 * Por ahora no hay lógica de negocio: los valores son marcadores.
 */
abstract class PanelServiceBase implements IPanelService
{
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

    public function obtenerResumen(): array
    {
        $usuario = Auth::user()->loadMissing('rol');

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
                ['titulo' => 'Ingresos',             'valor' => '$0.00'],
                ['titulo' => 'Por cobrar',           'valor' => '$0.00'],
                ['titulo' => 'Eventos activos',      'valor' => '0'],
                ['titulo' => 'Clientes registrados', 'valor' => '0'],
            ],
        ];
    }
}
