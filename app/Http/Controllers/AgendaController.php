<?php

namespace App\Http\Controllers;

use App\Interfaces\IAgendaService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Calendario mensual. La página se carga una vez; los eventos de cada mes llegan por JSON. */
class AgendaController extends Controller
{
    private const MAX_DIAS_POR_CONSULTA = 62;

    public function __construct(private readonly IAgendaService $servicio)
    {
    }

    public function index(Request $request): View
    {
        $usuario = $request->user()->loadMissing('rol');
        $mes     = $request->query('mes');
        $mes     = is_string($mes) && preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', $mes) ? $mes : now()->format('Y-m');

        return view('agenda.index', [
            'usuario'    => $usuario,
            'mes'        => $mes,
            'hoy'        => now()->format('Y-m-d'),
            'urlEventos' => $usuario->ruta('agenda.eventos'),
            'urlNuevo'   => $usuario->ruta('eventos.index', ['nuevo' => 1]),
        ]);
    }

    /** GET ?desde=YYYY-MM-DD&hasta=YYYY-MM-DD → eventos (solo nombre, estado y horas). */
    public function eventos(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);

        $desde = Carbon::createFromFormat('Y-m-d', $datos['desde'])->startOfDay();
        $hasta = Carbon::createFromFormat('Y-m-d', $datos['hasta'])->startOfDay();

        abort_if($desde->diffInDays($hasta) > self::MAX_DIAS_POR_CONSULTA, 422, 'El rango solicitado es demasiado grande.');

        $eventos = $this->servicio->eventosEntre($request->user(), $desde, $hasta)
            ->map(fn ($e) => [
                'id'     => $e->id,
                'nombre' => $e->nombre,
                'estado' => $e->estado,
                'inicio' => $e->fecha_inicio->format('Y-m-d H:i'),
                'fin'    => $e->fecha_fin?->format('Y-m-d H:i'),
            ])
            ->values();

        return response()->json(['eventos' => $eventos]);
    }
}
