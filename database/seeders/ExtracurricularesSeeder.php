<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExtracurricularesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('actividades_extracurriculares')->insertOrIgnore([
            ['nombre' => 'Futbol'],
            ['nombre' => 'Béisbol'],
            ['nombre' => 'Basquetbol'],
            ['nombre' => 'Voleibol'],
            ['nombre' => 'Activación física'],
            ['nombre' => 'Dibujo'],
            ['nombre' => 'Danza'],
            ['nombre' => 'Lectura'],
            ['nombre' => 'Ajedrez'],
            ['nombre' => 'Encuestas'],
        ]);
    }
}
