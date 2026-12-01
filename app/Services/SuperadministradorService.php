<?php

namespace App\Services;

use App\Interfaces\ISuperadministradorService;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SuperadministradorService extends PanelServiceBase implements ISuperadministradorService
{
    protected function acciones(): array
    {
        return [['etiqueta' => 'Dar de alta usuario', 'href' => Auth::user()->ruta('usuarios.index', ['nuevo' => 1]), 'principal' => false]];
    }

    /** Un renglón por administrador con el total de su equipo (él + sus gestores). */
    protected function desglose(User $usuario, ?array $ids): ?array
    {
        $admins = User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', Rol::ADMINISTRADOR))
            ->with('gestores:id,creado_por')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        $todos = $admins->flatMap(fn ($a) => $a->gestores->pluck('id')->push($a->id))->all();
        $ingresos = $this->metricas->ingresosPorUsuario($todos);
        $eventos  = $this->metricas->eventosPorUsuario($todos);

        $filas = $admins->map(function ($admin) use ($ingresos, $eventos) {
            $equipo = $admin->gestores->pluck('id')->push($admin->id);

            return [
                $admin->nombre,
                (string) $admin->gestores->count(),
                (string) $equipo->sum(fn ($id) => $eventos[$id] ?? 0),
                $this->moneda($equipo->sum(fn ($id) => $ingresos[$id] ?? 0)),
            ];
        })->all();

        return [
            'titulo'   => 'Ingresos por administrador',
            'columnas' => ['Administrador', 'Gestores', 'Eventos del equipo', 'Ingresos del equipo'],
            'filas'    => $filas,
        ];
    }
}
