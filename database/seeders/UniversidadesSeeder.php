<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Universidad;

class UniversidadesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Universidad::firstOrCreate([
            'codigo' => 'UTC'
        ], [
            'nombre' => 'Universidad Tecnológica de la Costa',
            'nombre_corto' => 'utcosta',
            'dominio' => 'utdelacosta.edu.mx',
            'patron_matricula' => '/^al\d{2}-\d{3}-\d{4}$/i',
            'longitud_prefijo' => 4,
        ]);

    }
}
