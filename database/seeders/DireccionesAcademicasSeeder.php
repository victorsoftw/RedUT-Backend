<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\DireccionAcademica;

class DireccionesAcademicasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $direcciones = [
            ['nombre' => 'DIRECCION EN CIENCIAS AGROPECUARIAS'],
            ['nombre' => 'DIRECCION DE NEGOCIOS'],
            ['nombre' => 'DIRECCION DE TECNOLOGIAS DE LA INFORMACION'],
        ];

        foreach ($direcciones as $dir) {
            DireccionAcademica::firstOrCreate($dir);
        }
    }
}
