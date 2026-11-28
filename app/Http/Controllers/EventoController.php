<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventoRequest;
use App\Interfaces\IEventoService;
use App\Interfaces\ISalonService;
use App\Models\Evento;
use App\Models\Rol;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Un solo controlador para los 3 roles. Las rutas viven bajo /{rol}/eventos y cada
 * prefijo ya está protegido por su middleware; la política EventoPolicy decide qué
 * eventos concretos se pueden editar o eliminar.
 */
class EventoController extends Controller
{
    public function __construct(
        private readonly IEventoService $servicio,
        private readonly ISalonService $salones,
    ) {
    }

    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', Evento::class);

        $usuario = $request->user()->loadMissing('rol');
        $buscar  = is_string($request->query('buscar')) ? trim($request->query('buscar')) : '';
        $estado  = $request->query('estado');
        $estado  = in_array($estado, Evento::ESTADOS, true) ? $estado : null;

        $eventos = $this->servicio->listar($usuario, $buscar !== '' ? mb_substr($buscar, 0, 100) : null, $estado);

        // Si se borró el último evento de la última página, vuelve a la página anterior.
        if ($eventos->currentPage() > 1 && $eventos->isEmpty()) {
            return redirect()->to($eventos->url($eventos->lastPage()));
        }

        return view('eventos.index', [
            'usuario'        => $usuario,
            'eventos'        => $eventos,
            'clientes'       => $this->servicio->clientesDisponibles($usuario),
            'salones'        => $this->salones->activos(),
            'estados'        => Evento::ESTADOS,
            'buscar'         => $buscar,
            'estado'         => $estado,
            'verResponsable' => ! $usuario->tieneRol(Rol::GESTOR),
            'puedeEliminar'  => Gate::allows('delete', Evento::class),
        ]);
    }

    public function store(EventoRequest $request): RedirectResponse
    {
        $usuario = $request->user();
        $evento  = $this->servicio->crear($usuario, $request->validated());

        return redirect()->to($usuario->ruta('eventos.index'))
            ->with('exito', "El evento «{$evento->nombre}» se creó correctamente.");
    }

    public function update(EventoRequest $request, Evento $evento): RedirectResponse
    {
        $this->servicio->actualizar($request->user(), $evento, $request->validated());

        return back()->with('exito', "El evento «{$evento->nombre}» se actualizó correctamente.");
    }

    public function destroy(Evento $evento): RedirectResponse
    {
        Gate::authorize('delete', $evento);

        $this->servicio->eliminar($evento);

        return back()->with('exito', "El evento «{$evento->nombre}» se eliminó.");
    }
}
