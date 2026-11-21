<?php

namespace App\Http\Controllers;

use App\Interfaces\IAdministradorService;
use Illuminate\Contracts\View\View;

class AdministradorController extends Controller
{
    public function __construct(private readonly IAdministradorService $servicio)
    {
    }

    public function panel(): View
    {
        return view('panel.resumen', $this->servicio->obtenerResumen());
    }
}
