<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * 1 superadministrador, 4 administradores y 2 gestores por administrador.
 *
 *   super@eventos.test
 *   ├─ admin1@eventos.test ── gestor1@eventos.test, gestor2@eventos.test
 *   ├─ admin2@eventos.test ── gestor3@eventos.test, gestor4@eventos.test
 *   ├─ admin3@eventos.test ── gestor5@eventos.test, gestor6@eventos.test
 *   └─ admin4@eventos.test ── gestor7@eventos.test, gestor8@eventos.test
 *
 * Contraseña de todos (solo desarrollo): Cambiar123!
 */
class UsuarioSeeder extends Seeder
{
    private const PASSWORD = 'Cambiar123!';

    public function run(): void
    {
        $roles = Rol::pluck('id', 'slug');
        $hash = Hash::make(self::PASSWORD);

        $super = User::updateOrCreate(['email' => 'super@eventos.test'], [
            'nombre'     => 'Superadministrador',
            'password'   => $hash,
            'rol_id'     => $roles[Rol::SUPERADMINISTRADOR],
            'activo'     => true,
            'activado_at' => now(),
            'creado_por' => null,
        ]);

        for ($a = 1; $a <= 4; $a++) {
            $admin = User::updateOrCreate(['email' => "admin{$a}@eventos.test"], [
                'nombre'     => "Administrador {$a}",
                'password'   => $hash,
                'rol_id'     => $roles[Rol::ADMINISTRADOR],
                'activo'     => true,
                'activado_at' => now(),
                'creado_por' => $super->id,
            ]);

            for ($g = 1; $g <= 2; $g++) {
                $n = ($a - 1) * 2 + $g;

                User::updateOrCreate(['email' => "gestor{$n}@eventos.test"], [
                    'nombre'     => "Gestor {$n}",
                    'password'   => $hash,
                    'rol_id'     => $roles[Rol::GESTOR],
                    'activo'     => true,
                    'activado_at' => now(),
                    'creado_por' => $admin->id,
                ]);
            }
        }
    }
}
