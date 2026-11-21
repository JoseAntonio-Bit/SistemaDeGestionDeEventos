<?php

namespace App\Services;

use App\Interfaces\IAdministradorService;

class AdministradorService extends PanelServiceBase implements IAdministradorService
{
    protected function titulo(): string
    {
        return 'Panel Administrativo';
    }

    protected function menuExtra(): array
    {
        return [['etiqueta' => 'Gestores', 'href' => '#', 'activo' => false]];
    }

    protected function acciones(): array
    {
        return [['etiqueta' => 'Dar de alta gestor', 'href' => '#', 'principal' => false]];
    }
}
