<?php

namespace App\Services;

use App\Interfaces\IMenuService;
use App\Models\Rol;
use App\Models\User;

class MenuService implements IMenuService
{
    public function para(User $usuario): array
    {
        $slug = $usuario->rol->slug;
        $activa = fn (string $patron) => request()->routeIs("{$slug}.{$patron}");

        $menuExtra = match ($slug) {
            Rol::SUPERADMINISTRADOR => [
                ['etiqueta' => 'Salones',   'href' => $usuario->ruta('salones.index'), 'activo' => $activa('salones.*')],
                ['etiqueta' => 'Usuarios',  'href' => $usuario->ruta('usuarios.index'), 'activo' => $activa('usuarios.*')],
                ['etiqueta' => 'Auditoría', 'href' => $usuario->ruta('auditoria.index'), 'activo' => $activa('auditoria.*')],
            ],
            Rol::ADMINISTRADOR => [
                ['etiqueta' => 'Gestores', 'href' => $usuario->ruta('usuarios.index'), 'activo' => $activa('usuarios.*')],
            ],
            default => [],
        };

        return [
            'tituloPanel' => match ($slug) {
                Rol::SUPERADMINISTRADOR => 'Panel Superadministrador',
                Rol::ADMINISTRADOR      => 'Panel Administrativo',
                default                 => 'Panel de Gestión',
            },
            'usuario'     => $usuario,
            'urlPanel'    => $usuario->ruta('panel'),
            'menuGestion' => [
                ['etiqueta' => 'Resumen General', 'href' => $usuario->ruta('panel'),         'activo' => $activa('panel')],
                ['etiqueta' => 'Eventos',         'href' => $usuario->ruta('eventos.index'), 'activo' => $activa('eventos.*')],
                ['etiqueta' => 'Pagos y Adeudos', 'href' => $usuario->ruta('pagos.index'),   'activo' => $activa('pagos.*')],
                ['etiqueta' => 'Agenda',          'href' => $usuario->ruta('agenda.index'),  'activo' => $activa('agenda.*')],
            ],
            'menuExtra'   => $menuExtra,
        ];
    }
}
