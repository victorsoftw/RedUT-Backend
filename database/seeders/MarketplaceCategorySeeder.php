<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MarketplaceCategory;

class MarketplaceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            // Académico
            ['nombre' => 'Libros de texto', 'icono' => '📚'],
            ['nombre' => 'Material escolar', 'icono' => '✏️'],
            ['nombre' => 'Asesorías académicas', 'icono' => '🎓'],
            ['nombre' => 'Proyectos y trabajos', 'icono' => '📝'],
            
            // Tecnología
            ['nombre' => 'Computadoras y laptops', 'icono' => '💻'],
            ['nombre' => 'Accesorios tech', 'icono' => '🖱️'],
            ['nombre' => 'Reparación tech', 'icono' => '🔧'],
            ['nombre' => 'Desarrollo de software', 'icono' => '⌨️'],
            
            // Diseño y multimedia
            ['nombre' => 'Diseño gráfico', 'icono' => '🎨'],
            ['nombre' => 'Fotografía y video', 'icono' => '📸'],
            ['nombre' => 'Edición', 'icono' => '🎬'],
            
            // Moda
            ['nombre' => 'Ropa', 'icono' => '👕'],
            ['nombre' => 'Accesorios', 'icono' => '👜'],
            
            // Comida
            ['nombre' => 'Comida casera', 'icono' => '🍕'],
            ['nombre' => 'Postres y repostería', 'icono' => '🍰'],
            ['nombre' => 'Catering para eventos', 'icono' => '🍽️'],
            
            // Transporte
            ['nombre' => 'Vehículos', 'icono' => '🚗'],
            ['nombre' => 'Transporte compartido', 'icono' => '🚙'],
            ['nombre' => 'Mudanzas', 'icono' => '🚚'],
            
            // Vivienda
            ['nombre' => 'Renta de cuartos', 'icono' => '🏠'],
            ['nombre' => 'Muebles', 'icono' => '🛋️'],
            
            // Deportes
            ['nombre' => 'Equipo deportivo', 'icono' => '⚽'],
            ['nombre' => 'Entrenamiento personal', 'icono' => '💪'],
            
            // Entretenimiento
            ['nombre' => 'Música y audio', 'icono' => '🎵'],
            ['nombre' => 'Instrumentos musicales', 'icono' => '🎸'],
            ['nombre' => 'Videojuegos', 'icono' => '🎮'],
            
            // Otros
            ['nombre' => 'Mascotas', 'icono' => '🐾'],
            ['nombre' => 'Salud y belleza', 'icono' => '💄'],
            ['nombre' => 'Limpieza', 'icono' => '🧹'],
            ['nombre' => 'Otro', 'icono' => '📦'],
        ];

        foreach ($categories as $category) {
            MarketplaceCategory::create($category);
        }
    }
}