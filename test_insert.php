<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = new App\Models\User();
$user->nombre = 'Jerussi';
$user->email = 'al05-050-0320@utdelacosta.edu.mx';
$user->password = bcrypt('Jerussi123');
$user->username = 'al05-050-0320';
$user->matricula = '05-050-0320';
$user->carrera_id = 17;
$user->rol_id = 4;
$user->nivel_actual = 'TSU';
$user->universidad_id = 1;
$user->direccion_academica_id = 3;
$user->anio_ingreso = 2020;
$user->fecha_ingreso = '2020-09-01';
$user->email_verified_at = now();
$user->estado = 'activo';
$user->activo = 1;
$user->save();

echo "User created with ID: " . $user->id . "\n";
