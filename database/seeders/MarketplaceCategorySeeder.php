<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MarketplaceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['nombre' => 'Alimentos y Bebidas'],
            ['nombre' => 'Tutorías y Asesorías'],
            ['nombre' => 'Material Escolar / Apuntes'],
            ['nombre' => 'Electrónica y Software'],
            ['nombre' => 'Ropa y Calzado'],
            ['nombre' => 'Servicios Generales'],
            ['nombre' => 'Transporte / Taxis Estudiantiles'],
            ['nombre' => 'Hospedaje / Foráneos'],
            ['nombre' => 'Manualidades y Artesanías'],
            ['nombre' => 'Otros'],
        ];

        foreach ($categories as $cat) {
            DB::table('marketplace_categories')->updateOrInsert(
                ['nombre' => $cat['nombre']],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}