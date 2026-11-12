<?php

namespace Database\Seeders;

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
            UtnaySeeder::class,           // UT de Nayarit (universidad, dirección, carreras y prefijos)
            AdminSeeder::class,
            ExtracurricularesSeeder::class,
            HobbiesSeeder::class,
            MarketplaceCategorySeeder::class,
            UtMarketCategorySeeder::class,
            EstudiantesPruebaUtnaySeeder::class
        ]);
    }
}
