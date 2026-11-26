<?php

namespace App\Services;

use App\Interfaces\IAdministradorService;
use App\Models\User;

class AdministradorService extends PanelServiceBase implements IAdministradorService
{
    protected function titulo(): string
    {
        return 'Panel Administrativo';
    }

    protected function menuExtra(): array
    {
        return [['etiqueta' => 'Gestores', 'href' => '#', 'activo' => false]];
    }

    protected function acciones(): array
    {
        return [['etiqueta' => 'Dar de alta gestor', 'href' => '#', 'principal' => false]];
    }

    /** Ingresos de sus propios eventos vs. los de sus gestores. */
    protected function detalles(User $usuario, ?array $ids): array
    {
        $idsGestores = array_values(array_diff($ids, [$usuario->id]));

        return [
            'ingresos' => [
                'Propios: ' . $this->moneda($this->metricas->ingresos([$usuario->id])),
                'De tus gestores: ' . $this->moneda($idsGestores ? $this->metricas->ingresos($idsGestores) : 0),
            ],
        ];
    }

    /** Un renglón por persona del equipo (él y cada gestor). */
    protected function desglose(User $usuario, ?array $ids): ?array
    {
        $gestores = $usuario->gestores()->orderBy('nombre')->get(['users.id', 'users.nombre']);
        $ingresos = $this->metricas->ingresosPorUsuario($ids);
        $eventos  = $this->metricas->eventosPorUsuario($ids);

        $filas = [[
            $usuario->nombre . ' (tú)',
            (string) ($eventos[$usuario->id] ?? 0),
            $this->moneda($ingresos[$usuario->id] ?? 0),
        ]];

        foreach ($gestores as $g) {
            $filas[] = [$g->nombre, (string) ($eventos[$g->id] ?? 0), $this->moneda($ingresos[$g->id] ?? 0)];
        }

        return [
            'titulo'   => 'Ingresos por persona',
            'columnas' => ['Persona', 'Eventos', 'Ingresos'],
            'filas'    => $filas,
        ];
    }
}
