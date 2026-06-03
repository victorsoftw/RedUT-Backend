<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DireccionesAcademicasSeeder extends Seeder
{
    public function run(): void
    {
        $ut = DB::table('universidades')->where('codigo', 'UTC')->first();
        if (!$ut) return;

        $direcciones = [
            ['nombre' => 'Dirección en Ciencias Agropecuarias', 'codigo' => 'DICA'],
            ['nombre' => 'Dirección de Negocios', 'codigo' => 'DINE'],
            ['nombre' => 'Dirección de Tecnologías de la Información', 'codigo' => 'DITI'],
        ];

        foreach ($direcciones as $dir) {
            DB::table('direcciones_academicas')->updateOrInsert(
                ['universidad_id' => $ut->id, 'codigo' => $dir['codigo']],
                ['nombre' => $dir['nombre']]
            );
        }
    }
}
