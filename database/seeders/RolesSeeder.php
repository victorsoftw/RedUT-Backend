<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = ['superadmin', 'admin', 'coordinador', 'estudiante'];

        foreach ($roles as $rol) {
            DB::table('roles')->insertOrIgnore(['nombre' => $rol]);
        }
    }
}

