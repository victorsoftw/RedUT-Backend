<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Carrera;
use App\Models\DireccionAcademica;
use App\Models\NivelEstudio;

class CarrerasSeeder extends Seeder
{
    
    public function run(): void
    {
        $tsu = NivelEstudio::where('nombre', 'tsu')->first();
        $ing = NivelEstudio::where('nombre', 'ingenieria')->first();
        $lic = NivelEstudio::where('nombre', 'licenciatura')->first();

        // Dirección: Ciencias Agropecuarias
        $agro = DireccionAcademica::where('codigo', 'DICA')->first();
        $carrerasAgro = [
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN AGROBIOTECNOLOGIA', 'codigo' => 'tsu_agro', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'INGENIERIA EN AGROBIOTECNOLOGIA', 'codigo' => 'ing_agrobio', 'nivel_estudio_id' => $ing->id],
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN PROCESOS ALIMENTARIOS', 'codigo' => 'tsu_procesos', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'INGENIERIA EN PROCESOS ALIMENTARIOS', 'codigo' => 'ing_procesos', 'nivel_estudio_id' => $ing->id],
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN ACUICULTURA', 'codigo' => 'tsu_acuicultura', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'INGENIERIA EN ACUICULTURA', 'codigo' => 'ing_acuicultura', 'nivel_estudio_id' => $ing->id],
        ];
            foreach ($carrerasAgro as $c) {
            Carrera::firstOrCreate(
                ['direccion_academica_id' => $agro->id, 'codigo' => $c['codigo']],
                [
                    'nombre' => $c['nombre'],
                    'nivel_estudio_id' => $c['nivel_estudio_id'],
                ]
            );
        }

        // Dirección: Negocios
        $neg = DireccionAcademica::where('codigo', 'DINE')->first();
        $carrerasNeg = [
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN TURISMO', 'codigo' => 'tsu_turismo', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'LICENCIATURA EN DESARROLLO TURISTICO SUSTENTABLE', 'codigo' => 'lic_desarrollo_turistico', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN ADMINISTRACION', 'codigo' => 'tsu_admin', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'LICENCIATURA EN GESTION DEL CAPITAL HUMANO', 'codigo' => 'lic_rrhh', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN MERCADOTECNIA', 'codigo' => 'tsu_mercadotecnia', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'LICENCIATURA EN INNOVACION DE NEGOCIOS Y MERCADOTECNIA', 'codigo' => 'lic_innovacion_mercado', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN GASTRONOMIA', 'codigo' => 'tsu_gastronomia', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'LICENCIATURA EN GASTRONOMIA', 'codigo' => 'lic_gastronomia', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'TECNICO SUPERIOR UNIVERSITARIO EN CONTADURIA', 'codigo' => 'tsu_contaduria', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'LICENCIATURA EN CONTADURIA', 'codigo' => 'lic_contaduria', 'nivel_estudio_id' => $lic->id],
        ];
            foreach ($carrerasNeg as $c) {
            Carrera::firstOrCreate(
                ['direccion_academica_id' => $neg->id, 'codigo' => $c['codigo']],
                [
                    'nombre' => $c['nombre'],
                    'nivel_estudio_id' => $c['nivel_estudio_id'],
                ]
            );
        }

        // Dirección: Tecnologías de la Información
        $ti = DireccionAcademica::where('codigo', 'DITI')->first();

        $carrerasTi = [
            ['nombre' => 'TSU EN TECNOLOGIAS DE LA INFORMACION AREA DESARROLLO DE SOFTWARE MULTIPLATAFORMA', 'codigo' => 'tidsm', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'INGENIERIA EN DESARROLLO Y GESTION DE SOFTWARE', 'codigo' => 'idgs', 'nivel_estudio_id' => $ing->id],
        ];
            foreach ($carrerasTi as $c) {
            Carrera::firstOrCreate(
                ['direccion_academica_id' => $ti->id, 'codigo' => $c['codigo']],
                [
                    'nombre' => $c['nombre'],
                    'nivel_estudio_id' => $c['nivel_estudio_id'],
                ]
            );
        }
    }
}
