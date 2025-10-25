<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EstadoSentimentalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('sentimental_statuses')->insert([
            ['status' => 'En una relación'],
            ['status' => 'Soltero'],
            ['status' => 'Soltera'],
            ['status' => 'Comprometido'],
            ['status' => 'Comprometida'],
        ]);
    }
}
