<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UniversidadesSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('universidades')->updateOrInsert(
            ['codigo' => 'UTC'],
            [
                'nombre' => 'Universidad Tecnológica de la Costa',
                'nombre_corto' => 'utcosta',
                'dominio' => 'utdelacosta.edu.mx',
                'patron_matricula' => '/^al\d{2}-\d{3}-\d{4}$/i',
                'longitud_prefijo' => 4,
            ]
        );
    }
}
