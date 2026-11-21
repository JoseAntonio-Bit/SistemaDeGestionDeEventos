<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Rol::SUPERADMINISTRADOR => 'Superadministrador',
            Rol::ADMINISTRADOR      => 'Administrador',
            Rol::GESTOR             => 'Gestor',
        ];

        foreach ($roles as $slug => $nombre) {
            Rol::updateOrCreate(['slug' => $slug], ['nombre' => $nombre]);
        }

        // Usuarios de desarrollo. CAMBIA estas contraseñas antes de producción.
        $usuarios = [
            ['Super Admin', 'super@eventos.test',   Rol::SUPERADMINISTRADOR],
            ['Administrador', 'admin@eventos.test', Rol::ADMINISTRADOR],
            ['Gestor', 'gestor@eventos.test',       Rol::GESTOR],
        ];

        foreach ($usuarios as [$nombre, $email, $slug]) {
            User::updateOrCreate(['email' => $email], [
                'nombre'   => $nombre,
                'password' => Hash::make('Cambiar123!'),
                'rol_id'   => Rol::where('slug', $slug)->value('id'),
                'activo'   => true,
            ]);
        }
    }
}
