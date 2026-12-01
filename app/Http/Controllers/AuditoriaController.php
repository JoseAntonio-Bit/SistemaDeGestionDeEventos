<?php

namespace App\Http\Controllers;

use App\Interfaces\IAuditoriaService;
use App\Models\Bitacora;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** Panel de auditoría: solo lectura y solo para el superadministrador. */
class AuditoriaController extends Controller
{
    public function __construct(private readonly IAuditoriaService $servicio)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Bitacora::class);

        $validador = Validator::make($request->query(), [
            'usuario' => ['nullable', 'integer'],
            'accion'  => ['nullable', 'string', 'max:60'],
            'desde'   => ['nullable', 'date_format:Y-m-d'],
            'hasta'   => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'buscar'  => ['nullable', 'string', 'max:100'],
        ], [
            'desde.date_format'      => 'La fecha «desde» no es válida.',
            'hasta.date_format'      => 'La fecha «hasta» no es válida.',
            'hasta.after_or_equal'   => 'La fecha «hasta» no puede ser anterior a «desde».',
        ]);

        $filtros = $validador->fails() ? [] : array_filter($validador->validated(), fn ($v) => $v !== null && $v !== '');

        return view('auditoria.index', [
            'usuario'      => $request->user()->loadMissing('rol'),
            'registros'    => $this->servicio->listar($filtros),
            'filtros'      => $filtros,
            'usuarios'     => $this->servicio->usuariosParaFiltro(),
            'acciones'     => Bitacora::ACCIONES,
            'modulos'      => Bitacora::MODULOS,
            'errorFiltros' => $validador->fails() ? $validador->errors()->first() : null,
        ]);
    }
}
