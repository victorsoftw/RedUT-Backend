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
            ['nombre' => 'DIRECCION EN CIENCIAS AGROPECUARIAS', 'codigo' => 'DICA'],
            ['nombre' => 'DIRECCION DE NEGOCIOS', 'codigo' => 'DINE'],
            ['nombre' => 'DIRECCION DE TECNOLOGIAS DE LA INFORMACION', 'codigo' => 'DITI'],
        ];

        foreach ($direcciones as $dir) {
            DireccionAcademica::firstOrCreate(
                ['universidad_id' => $ut->id, 'nombre' => $dir['nombre']],
                ['codigo' => $dir['codigo']]
            );
        }
    }
}
