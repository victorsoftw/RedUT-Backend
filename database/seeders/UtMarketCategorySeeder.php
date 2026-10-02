<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UtMarketCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['nombre' => 'Playeras',        'slug' => 'playeras',        'icono' => 'shirt',         'orden' => 1],
            ['nombre' => 'Gorras',           'slug' => 'gorras',          'icono' => 'hat',           'orden' => 2],
            ['nombre' => 'Termos',           'slug' => 'termos',          'icono' => 'cup-soda',      'orden' => 3],
            ['nombre' => 'Sudaderas',        'slug' => 'sudaderas',       'icono' => 'layers',        'orden' => 4],
            ['nombre' => 'Mochilas',         'slug' => 'mochilas',        'icono' => 'backpack',      'orden' => 5],
            ['nombre' => 'Loncheras',        'slug' => 'loncheras',       'icono' => 'package',       'orden' => 6],
            ['nombre' => 'Llaveros',         'slug' => 'llaveros',        'icono' => 'key',           'orden' => 7],
            ['nombre' => 'Material Escolar', 'slug' => 'material-escolar','icono' => 'book-open',     'orden' => 8],
            ['nombre' => 'Electrónica',      'slug' => 'electronica',     'icono' => 'cpu',           'orden' => 9],
            ['nombre' => 'Otros',            'slug' => 'otros',           'icono' => 'grid',          'orden' => 10],
        ];

        foreach ($categories as $cat) {
            DB::table('ut_market_categories')->insertOrIgnore([
                'nombre'     => $cat['nombre'],
                'slug'       => $cat['slug'],
                'icono'      => $cat['icono'],
                'orden'      => $cat['orden'],
                'activo'     => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
