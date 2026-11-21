<?php

namespace App\Http\Controllers;

use App\Interfaces\ISuperadministradorService;
use Illuminate\Contracts\View\View;

class SuperadministradorController extends Controller
{
    public function __construct(private readonly ISuperadministradorService $servicio)
    {
    }

    public function panel(): View
    {
        return view('panel.resumen', $this->servicio->obtenerResumen());
    }
}
