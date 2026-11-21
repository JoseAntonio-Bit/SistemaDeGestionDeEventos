<?php

namespace App\Services;

use App\Interfaces\IGestorService;

class GestorService extends PanelServiceBase implements IGestorService
{
    protected function titulo(): string
    {
        return 'Panel de Gestión';
    }
}
