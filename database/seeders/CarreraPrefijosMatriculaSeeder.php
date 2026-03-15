<?php

namespace Database\Seeders;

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

        /**
         * Mapeo de prefijos a códigos EXACTOS de carreras TSU
         * Siempre se asigna la carrera TSU base, el sistema calculará si debe ir a ingeniería
         */
        $prefijos = [
            'al01' => 'admin',              // Administración
            'al02' => 'agro',               // Agrobiotecnología
            'al03' => 'mercadotecnia',      // Mercadotecnia
            'al04' => 'procesos',           // Procesos Alimentarios
            'al05' => 'tidsm',              // Tecnologías de la Información
            'al06' => 'acuicultura',        // Acuicultura
            'al07' => 'turismo',            // Turismo
            'al08' => 'gastronomia',        // Gastronomía
            'al09' => 'contaduria',         // Contaduría
        ];

        foreach ($prefijos as $prefijo => $codigoCarrera) {
            // Buscar la carrera TSU con el código exacto
            $carrera = Carrera::where('codigo', $codigoCarrera)->first();
            
            if ($carrera) {
                CarreraPrefijoMatricula::firstOrCreate([
                    'universidad_id' => $ut->id,
                    'prefijo' => $prefijo,
                ], [
                    'carrera_id' => $carrera->id,
                ]);
                
                echo "✅ Prefijo {$prefijo} → {$carrera->nombre}\n";
            } else {
                echo "❌ ERROR: No se encontró carrera con código '{$codigoCarrera}' para prefijo {$prefijo}\n";
            }
        }
    }
}