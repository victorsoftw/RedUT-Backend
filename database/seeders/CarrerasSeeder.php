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
            ['nombre' => 'Técnico Superior Universitario en Agrobiotecnología', 'codigo' => 'agro', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Ingeniería en Agrobiotecnología', 'codigo' => 'ing_agrobio', 'nivel_estudio_id' => $ing->id],
            ['nombre' => 'Técnico Superior Universitario en Procesos Alimentarios', 'codigo' => 'procesos', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Ingeniería en Procesos Alimentarios', 'codigo' => 'ing_procesos', 'nivel_estudio_id' => $ing->id],
            ['nombre' => 'Técnico Superior Universitario en Acuicultura', 'codigo' => 'acuicultura', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Ingeniería en Acuicultura', 'codigo' => 'ing_acuicultura', 'nivel_estudio_id' => $ing->id],
        ];
            foreach ($carrerasAgro as $c) {
            Carrera::updateOrCreate(
                ['direccion_academica_id' => $agro->id, 'codigo' => $c['codigo']],
                [
                    'nombre' => $c['nombre'],
                    'nivel_estudio_id' => $c['nivel_estudio_id'],
                ]
            );}
        // Dirección: Negocios
        $neg = DireccionAcademica::where('codigo', 'DINE')->first();
        $carrerasNeg = [
            ['nombre' => 'Técnico Superior Universitario en Turismo', 'codigo' => 'turismo', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Licenciatura en Desarrollo Turístico Sustentable', 'codigo' => 'lic_desarrollo_turistico', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'Técnico Superior Universitario en Administración', 'codigo' => 'admin', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Licenciatura en Gestión del Capital Humano', 'codigo' => 'lic_rrhh', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'Técnico Superior Universitario en Mercadotecnia', 'codigo' => 'mercadotecnia', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Licenciatura en Innovación de Negocios y Mercadotecnia', 'codigo' => 'lic_innovacion_mercado', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'Técnico Superior Universitario en Gastronomía', 'codigo' => 'gastronomia', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Licenciatura en Gastronomía', 'codigo' => 'lic_gastronomia', 'nivel_estudio_id' => $lic->id],
            ['nombre' => 'Técnico Superior Universitario en Contaduría', 'codigo' => 'contaduria', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Licenciatura en Contaduría', 'codigo' => 'lic_contaduria', 'nivel_estudio_id' => $lic->id],
        ];
            foreach ($carrerasNeg as $c) {
            Carrera::updateOrCreate(
                ['direccion_academica_id' => $neg->id, 'codigo' => $c['codigo']],
                [
                    'nombre' => $c['nombre'],
                    'nivel_estudio_id' => $c['nivel_estudio_id'],
                ]
            );}
        // Dirección: Tecnologías de la Información
        $ti = DireccionAcademica::where('codigo', 'DITI')->first();
        $carrerasTi = [
            ['nombre' => 'TSU en Tecnologías de la Información área Desarrollo de Software Multiplataforma', 'codigo' => 'tidsm', 'nivel_estudio_id' => $tsu->id],
            ['nombre' => 'Ingeniería en Desarrollo y Gestión de Software', 'codigo' => 'idgs', 'nivel_estudio_id' => $ing->id],
        ];
            foreach ($carrerasTi as $c) {
            Carrera::updateOrCreate(
                ['direccion_academica_id' => $ti->id, 'codigo' => $c['codigo']],
                [
                    'nombre' => $c['nombre'],
                    'nivel_estudio_id' => $c['nivel_estudio_id'],
                ]
            );
        }
    }
}
