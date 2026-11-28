<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
            UsuarioSeeder::class,
            SalonSeeder::class,
            DatosDemoSeeder::class,   // clientes, eventos y pagos de ejemplo
        ]);
    }
}
