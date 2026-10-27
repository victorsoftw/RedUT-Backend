<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Uses updateOrInsert so repeated deploys don't crash with duplicate key errors.
     */
    public function run(): void
    {
        $superadminRole = DB::table('roles')->where('nombre', 'superadmin')->first();
        $adminRole = DB::table('roles')->where('nombre', 'admin')->first();

        $users = [
            [
                'nombre'            => 'Victor',
                'username'          => 'superadmin',
                'email'             => 'bautistavictorsaul@gmail.com',
                'password'          => Hash::make('RedUT@Sup3r#2026!'),
                'carrera_id'        => 18,
                'rol_id'            => $superadminRole->id,
                'email_verified_at' => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
            [
                'nombre'            => 'Brandon',
                'username'          => 'admin1',
                'email'             => 'brandongongon10@gmail.com',
                'password'          => Hash::make('RedUT@Adm1n#Bran!'),
                'carrera_id'        => 18,
                'rol_id'            => $adminRole->id,
                'email_verified_at' => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
            [
                'nombre'            => 'Williams',
                'username'          => 'admin2',
                'email'             => 'ugartew7@gmail.com',
                'password'          => Hash::make('RedUT@Adm1n#Will!'),
                'carrera_id'        => 18,
                'rol_id'            => $adminRole->id,
                'email_verified_at' => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
            [
                'nombre'            => 'raul',
                'username'          => 'admin3',
                'email'             => 'raulb0651@gmail.com',
                'password'          => Hash::make('RedUT@Adm1n#Raul!'),
                'carrera_id'        => 18,
                'rol_id'            => $adminRole->id,
                'email_verified_at' => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ],
        ];

        // Solo inserta si el usuario no existe: así cada deploy NO vuelve a
        // sobrescribir la contraseña que el admin haya cambiado en producción.
        foreach ($users as $user) {
            $exists = DB::table('users')
                ->where('username', $user['username'])
                ->orWhere('email', $user['email'])
                ->exists();

            if (! $exists) {
                DB::table('users')->insert($user);
            }
        }
    }
}
