<?php

namespace Database\Seeders;

use App\Models\Salon;
use Illuminate\Database\Seeder;

class SalonSeeder extends Seeder
{
    public function run(): void
    {
        $salones = [
            ['Salón Los Arcos',      250, 'Av. Universidad 120, San Luis Potosí'],
            ['Jardín Villa Real',    180, 'Carretera a Rioverde km 5'],
            ['Hacienda San Miguel',  400, 'Camino a la Hacienda s/n'],
            ['Terraza Imperial',     120, 'Av. Carranza 800, piso 12'],
        ];

        foreach ($salones as [$nombre, $capacidad, $direccion]) {
            Salon::updateOrCreate(['nombre' => $nombre], [
                'capacidad'      => $capacidad,
                'direccion'      => $direccion,
                'margen_minutos' => 0,
                'activo'         => true,
            ]);
        }
    }
}
