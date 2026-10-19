<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MarketplaceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * 'restringida' = true means students need a special permit to publish.
     * 'evento_activo' = true unlocks the category for ALL students during events.
     * Only "Alimentos y Bebidas" (id=1) is restricted by default.
     */
    public function run(): void
    {
        $categories = [
            ['nombre' => 'Alimentos y Bebidas',      'restringida' => true],
            ['nombre' => 'Tutorías y Asesorías',      'restringida' => false],
            ['nombre' => 'Material Escolar / Apuntes','restringida' => false],
            ['nombre' => 'Electrónica y Software',    'restringida' => false],
            ['nombre' => 'Ropa y Calzado',            'restringida' => false],
            ['nombre' => 'Servicios Generales',       'restringida' => false],
            ['nombre' => 'Manualidades y Artesanías', 'restringida' => false],
            ['nombre' => 'Otros',                     'restringida' => false],
        ];

        foreach ($categories as $cat) {
            DB::table('marketplace_categories')->updateOrInsert(
                ['nombre' => $cat['nombre']],
                [
                    'restringida'   => $cat['restringida'],
                    'evento_activo' => false,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]
            );
        }
    }
}
