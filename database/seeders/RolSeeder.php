<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            Rol::SUPERADMINISTRADOR => 'Superadministrador',
            Rol::ADMINISTRADOR      => 'Administrador',
            Rol::GESTOR             => 'Gestor',
        ] as $slug => $nombre) {
            Rol::updateOrCreate(['slug' => $slug], ['nombre' => $nombre]);
        }
    }
}
