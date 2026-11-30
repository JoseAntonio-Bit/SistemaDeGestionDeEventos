<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalonRequest;
use App\Interfaces\ISalonService;
use App\Models\Salon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Gestión de salones. Las rutas solo existen bajo /superadministrador y SalonPolicy lo vuelve a exigir. */
class SalonController extends Controller
{
    public function __construct(private readonly ISalonService $servicio)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', Salon::class);

        $salones = $this->servicio->listar();

        // Si se eliminó el último salón de la última página, vuelve a la página anterior.
        if ($salones->currentPage() > 1 && $salones->isEmpty()) {
            return redirect()->to($salones->url($salones->lastPage()));
        }

        return view('salones.index', [
            'usuario' => $request->user()->loadMissing('rol'),
            'salones' => $salones,
        ]);
    }

    public function store(SalonRequest $request): RedirectResponse
    {
        $salon = $this->servicio->crear($request->validated(), $request->file('imagen'));

        return redirect()->to($request->user()->ruta('salones.index'))
            ->with('exito', "El salón «{$salon->nombre}» se agregó correctamente.");
    }

    public function update(SalonRequest $request, Salon $salon): RedirectResponse
    {
        $this->servicio->actualizar($salon, $request->validated(), $request->file('imagen'), $request->boolean('quitar_imagen'));

        return back()->with('exito', "El salón «{$salon->nombre}» se actualizó correctamente.");
    }

    public function destroy(Salon $salon): RedirectResponse
    {
        Gate::authorize('delete', $salon);

        $this->servicio->eliminar($salon);

        return back()->with('exito', "El salón «{$salon->nombre}» se eliminó.");
    }
}
