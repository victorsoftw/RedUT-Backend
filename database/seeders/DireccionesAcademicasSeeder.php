<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\DireccionAcademica;
use App\Models\Universidad;

class DireccionesAcademicasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
            $ut = Universidad::where('codigo', 'UTC')->firstOrFail();

        $direcciones = [
            ['nombre' => 'Dirección en Ciencias Agropecuarias', 'codigo' => 'DICA'],
            ['nombre' => 'Dirección de Negocios', 'codigo' => 'DINE'],
            ['nombre' => 'Dirección de Tecnologías de la Información', 'codigo' => 'DITI'],
        ];

        foreach ($direcciones as $dir) {
            DireccionAcademica::updateOrCreate(
                ['universidad_id' => $ut->id, 'codigo' => $dir['codigo']],
                ['nombre' => $dir['nombre']]
            );
        }
    }
}
