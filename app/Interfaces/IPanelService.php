<?php

namespace App\Interfaces;

interface IPanelService
{
    /** Datos que necesita la vista del panel (menú, botones y tarjetas según el rol). */
    public function obtenerResumen(): array;
}
