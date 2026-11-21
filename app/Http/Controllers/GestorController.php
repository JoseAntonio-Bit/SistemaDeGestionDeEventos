<?php

namespace App\Http\Controllers;

use App\Interfaces\IGestorService;
use Illuminate\Contracts\View\View;

class GestorController extends Controller
{
    public function __construct(private readonly IGestorService $servicio)
    {
    }

    public function panel(): View
    {
        return view('panel.resumen', $this->servicio->obtenerResumen());
    }
}
