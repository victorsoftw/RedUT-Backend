<?php
require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/api/coordinator/events', 'POST', [
    'titulo' => 'Test event',
    'descripcion' => 'Test',
    'lugar' => 'Test',
    'fecha_inicio' => '2026-05-28 10:00:00',
    'fecha_fin' => '2026-05-28 12:00:00',
    'categoria' => 'academico'
]);
$request->headers->set('Accept', 'application/json');

// Login as coordinator
$user = App\Models\User::where('rol_id', 3)->first();
if (!$user) die("No coordinator found\n");
$app->make('auth')->guard('sanctum')->setUser($user);

$response = $kernel->handle($request);
echo "Status: " . $response->getStatusCode() . "\n";
echo "Content: " . $response->getContent() . "\n";
