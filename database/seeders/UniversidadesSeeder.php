<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UniversidadesSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('universidades')->updateOrInsert(
            ['codigo' => 'UTC'],
            [
                'nombre' => 'Universidad Tecnológica de la Costa',
                'nombre_corto' => 'UTC',
                'dominio' => 'utdelacosta.edu.mx',
                'patron_matricula' => '/^al\d{2}-\d{3}-\d{4}$/i',
                'longitud_prefijo' => 4,
            ] + $this->camposNuevos([
                'registro_abierto' => true,
                'ejemplo_correo' => 'al05-023-0323@utdelacosta.edu.mx',
            ])
        );
    }

    /** Solo incluye columnas que ya existen (por si aún no se corre la migración). */
    private function camposNuevos(array $campos): array
    {
        return array_filter($campos, fn($col) => \Illuminate\Support\Facades\Schema::hasColumn('universidades', $col), ARRAY_FILTER_USE_KEY);
    }
}
