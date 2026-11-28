<?php

namespace App\Http\Controllers;

use App\Interfaces\IDisponibilidadService;
use App\Models\Salon;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Horarios ocupados de un salón en un día. Solo devuelve horas (nunca nombres ni datos de eventos),
 * porque el salón es compartido y el usuario debe saber cuándo está ocupado aunque el evento no sea suyo.
 */
class DisponibilidadController extends Controller
{
    public function __construct(private readonly IDisponibilidadService $servicio)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'salon'   => ['required', 'integer', 'exists:salones,id'],
            'fecha'   => ['required', 'date_format:Y-m-d'],
            'excluir' => ['nullable', 'integer'],
        ]);

        $salon = Salon::findOrFail($datos['salon']);
        $dia   = Carbon::createFromFormat('Y-m-d', $datos['fecha'])->startOfDay();

        $ocupado = $this->servicio->ocupadoEn($salon, $dia, isset($datos['excluir']) ? (int) $datos['excluir'] : null)
            ->map(fn ($e) => [
                'inicio' => $e->fecha_inicio->format('Y-m-d H:i'),
                'fin'    => ($e->fecha_fin ?? $e->fecha_inicio)->format('Y-m-d H:i'),
            ])
            ->values();

        return response()->json(['margen_minutos' => $salon->margen_minutos, 'ocupado' => $ocupado]);
    }
}
