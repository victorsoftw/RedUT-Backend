<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NivelesEstudioSeeder extends Seeder
{
    public function run(): void
    {
        $niveles = [
            ['nombre' => 'tsu',          'descripcion' => 'Técnico Superior Universitario', 'estado' => 'disponible'],
            ['nombre' => 'ingenieria',   'descripcion' => 'Ingeniería',                     'estado' => 'disponible'],
            ['nombre' => 'licenciatura', 'descripcion' => 'Licenciatura',                   'estado' => 'disponible'],
        ];

        foreach ($niveles as $nivel) {
            DB::table('niveles_estudio')->updateOrInsert(['nombre' => $nivel['nombre']], $nivel);
        }
    }
}
