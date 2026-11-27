<?php

namespace App\Interfaces;

use App\Models\User;

interface IMenuService
{
    /** Variables que necesita el layout del panel: título, menús, usuario y URL del panel. */
    public function para(User $usuario): array;
}
