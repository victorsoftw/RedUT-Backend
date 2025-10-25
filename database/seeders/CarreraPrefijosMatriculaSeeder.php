<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Universidad;
use App\Models\Carrera;
use App\Models\CarreraPrefijoMatricula;

class CarreraPrefijosMatriculaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ut = Universidad::where('codigo', 'UTC')->firstOrFail();

        // Relación de prefijos con la carrera base (sin importar el nivel)
        $prefijos = [
            'al01' => 'admin',
            'al02' => 'agro',
            'al03' => 'mercadotecnia',
            'al04' => 'procesos',
            'al05' => 'tidsm',
            'al06' => 'acuicultura',
            'al07' => 'turismo',
            'al08' => 'gastronomia',
            'al09' => 'contaduria',
        ];

        foreach ($prefijos as $prefijo => $codigoCarrera) {
            $carrera = Carrera::where('codigo', 'like', "%{$codigoCarrera}%")->first();
            if ($carrera) {
                CarreraPrefijoMatricula::firstOrCreate([
                    'universidad_id' => $ut->id,
                    'carrera_id' => $carrera->id,
                    'prefijo' => $prefijo,
                ]);
            }
        }
    }
}
