<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CarreraPrefijosMatriculaSeeder extends Seeder
{
    public function run(): void
    {
        $ut = DB::table('universidades')->where('codigo', 'UTC')->first();
        if (!$ut) return;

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
            $carrera = DB::table('carreras')->where('codigo', $codigoCarrera)->first();
            
            if ($carrera) {
                DB::table('carrera_prefijos_matricula_tables')->updateOrInsert(
                    [
                        'universidad_id' => $ut->id,
                        'prefijo' => $prefijo,
                    ],
                    [
                        'carrera_id' => $carrera->id,
                    ]
                );
            }
        }
    }
}