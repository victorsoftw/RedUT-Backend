<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;


class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::where('nombre', 'superadmin')->first();

        User::create([
            'nombre' => 'Victor',
            'username' => 'superadmin',
            'email' => 'bautistavictorsaul@gmail.com',
            'password' => Hash::make('1072messirve29'),
            'universidad_id' => 1,
            'direccion_academica_id' => 3,
            'carrera_id' => 16,
            'rol_id' => $adminRole->id,
            'email_verified_at' => now(),
        ]);
    }
}
