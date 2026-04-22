<?php

namespace Database\Seeders;

use App\Models\CarreraPrefijoMatricula;
use App\Models\NivelEstudio;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            UniversidadesSeeder::class,
            DireccionesAcademicasSeeder::class,
            NivelesEstudioSeeder::class,
            CarrerasSeeder::class,
            CarreraPrefijosMatriculaSeeder::class,
            AdminSeeder::class,
            ExtracurricularesSeeder::class,
            HobbiesSeeder::class,
            MarketplaceCategorySeeder::class,
        ]);
    }
}
