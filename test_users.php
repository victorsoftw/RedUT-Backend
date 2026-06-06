<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$users = App\Models\User::where('rol_id', 4)->where('estado', 'activo')->get();
echo "Total active students: " . $users->count() . "\n";
foreach ($users as $u) {
    echo "ID: $u->id, Name: $u->nombre, CarreraID: $u->carrera_id\n";
}
