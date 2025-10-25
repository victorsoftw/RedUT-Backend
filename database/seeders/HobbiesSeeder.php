<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HobbiesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('hobbies')->insert([
            ['nombre' => 'Deportes'],
            ['nombre' => 'Musica'],
            ['nombre' => 'Arte'],
            ['nombre' => 'Tecnología'],
            ['nombre' => 'Viajes'],
            ['nombre' => 'Lectura'],
            ['nombre' => 'Cocina'],
            ['nombre' => 'Jardinería'],
            ['nombre' => 'Fotografía'],
            ['nombre' => 'Gym'],
            ['nombre' => 'Videojuegos'],
            ['nombre' => 'Cine'],
            ['nombre' => 'Baile'],
            ['nombre' => 'Yoga'],
            ['nombre' => 'Meditación'],
            ['nombre' => 'Pesca'],
            ['nombre' => 'Senderismo'],
            ['nombre' => 'Camping'],
            ['nombre' => 'Astronomía'],
        ]);
    }
}
