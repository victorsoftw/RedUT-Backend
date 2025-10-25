<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\NivelEstudio;

class NivelesEstudioSeeder extends Seeder
{
    public function run(): void
    {
        $niveles = [
            ['nombre' => 'tsu',          'descripcion' => 'Técnico Superior Universitario', 'estado' => 'disponible'],
            ['nombre' => 'ingenieria',   'descripcion' => 'Ingeniería',                     'estado' => 'disponible'],
            ['nombre' => 'licenciatura', 'descripcion' => 'Licenciatura',                   'estado' => 'disponible'],
            ['nombre' => 'maestria',     'descripcion' => 'Maestría',                       'estado' => 'no_disponible'],
            ['nombre' => 'doctorado',    'descripcion' => 'Doctorado',                      'estado' => 'no_disponible'],
        ];

        foreach ($niveles as $nivel) {
            NivelEstudio::firstOrCreate(['nombre' => $nivel['nombre']], $nivel);
        }
    }
}
