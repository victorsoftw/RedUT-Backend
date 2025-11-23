<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Rol;


class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $superadminRole = Rol::where('nombre', 'superadmin')->first();

        User::create([
            'nombre' => 'Victor',
            'username' => 'superadmin',
            'email' => 'bautistavictorsaul@gmail.com',
            'password' => Hash::make('1072messirve29'),
            'universidad_id' => 1,
            'direccion_academica_id' => 3,
            'carrera_id' => 18,
            'rol_id' => $superadminRole->id,
            'email_verified_at' => now(),
        ]);

        $admin1 = Rol::where('nombre', 'admin')->first();

        User::create([
            'nombre' => 'Brandon',
            'username' => 'admin1',
            'email' => 'brandongongon10@gmail.com',
            'password' => Hash::make(' '),
            'universidad_id' => 1,
            'direccion_academica_id' => 3,
            'carrera_id' => 18,
            'rol_id' => $admin1->id,
            'email_verified_at' => now(),

        ]);

        $admin2 = Rol::where('nombre', 'admin')->first();

        User::create([
            'nombre' => 'Williams',
            'username' => 'admin2',
            'email' => 'ugartew7@gmail.com',
            'password' => Hash::make(' '),
            'universidad_id' => 1,
            'direccion_academica_id' => 3,
            'carrera_id' => 18,
            'rol_id' => $admin2->id,
            'email_verified_at' => now(),
        ]);
    }
}
