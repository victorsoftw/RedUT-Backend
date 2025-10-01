<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Carrera;
use App\Models\DireccionAcademica;

class CarrerasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Carreras para DIRECCION EN CIENCIAS AGROPECUARIAS
        $agro = DireccionAcademica::where('nombre', 'DIRECCION EN CIENCIAS AGROPECUARIAS')->first();
        $carrerasAgro = [
            'TECNICO SUPERIOR UNIVERSITARIO EN AGROBIOTECNOLOGIA',
            'INGENIERIA EN AGROBIOTECNOLOGIA',
            'TECNICO SUPERIOR UNIVERSITARIO EN PROCESOS ALIMENTARIOS',
            'INGENIERIA EN PROCESOS ALIMENTARIOS',
            'TECNICO SUPERIOR UNIVERSITARIO EN ACUICULTURA',
            'INGENIERIA EN ACUICULTURA'
        ];
        foreach ($carrerasAgro as $carrera) {
            Carrera::firstOrCreate([
                'nombre' => $carrera,
                'direccion_academica_id' => $agro->id,
            ]);
        }

        // 2. Carreras para DIRECCION DE NEGOCIOS
        $negocios = DireccionAcademica::where('nombre', 'DIRECCION DE NEGOCIOS')->first();
        $carrerasNegocios = [
            'TECNICO SUPERIOR UNIVERSITARIO EN TURISMO',
            'LICENCIATURA EN DESARROLLO TURISTICO SUSTENTABLE',
            'TECNICO SUPERIOR UNIVERSITARIO EN ADMINISTRACION',
            'LICENCIATURA EN GESTION DEL CAPITAL HUMANO',
            'TECNICO SUPERIOR UNIVERSITARIO EN MERCADOTECNIA',
            'LICENCIATURA EN INNOVACION DE NEGOCIOS Y MERCADOTECNIA',
            'TECNICO SUPERIOR UNIVERSITARIO EN GASTRONOMIA',
            'LICENCIATURA EN GASTRONOMIA'
        ];
        foreach ($carrerasNegocios as $carrera) {
            Carrera::firstOrCreate([
                'nombre' => $carrera,
                'direccion_academica_id' => $negocios->id,
            ]);
        }

        // 3. Carreras para DIRECCION DE TECNOLOGIAS DE LA INFORMACION
        $ti = DireccionAcademica::where('nombre', 'DIRECCION DE TECNOLOGIAS DE LA INFORMACION')->first();
        $carrerasTI = [
            'TSU EN TECNOLOGIAS DE LA INFORMACION AREA DESARROLLO DE SOFTWARE MULTIPLATAFORMA',
            'INGENIERIA EN DESAROLLO Y GESTION DE SOFTWARE'
        ];
        foreach ($carrerasTI as $carrera) {
            Carrera::firstOrCreate([
                'nombre' => $carrera,
                'direccion_academica_id' => $ti->id,
            ]);
        }
    }
}
