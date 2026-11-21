<?php

namespace App\Services;

use App\Interfaces\ISuperadministradorService;

class SuperadministradorService extends PanelServiceBase implements ISuperadministradorService
{
    protected function titulo(): string
    {
        return 'Panel Superadministrador';
    }

    protected function menuExtra(): array
    {
        return [
            ['etiqueta' => 'Usuarios',  'href' => '#', 'activo' => false],
            ['etiqueta' => 'Auditoría', 'href' => '#', 'activo' => false],
        ];
    }

    protected function acciones(): array
    {
        return [['etiqueta' => 'Dar de alta usuario', 'href' => '#', 'principal' => false]];
    }
}
