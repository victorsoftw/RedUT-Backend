<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = App\Models\User::find(6); // The newly created Jerussi
Auth::login($user);

// Create an instance of the controller and call the method
$controller = app()->make(\App\Http\Controllers\MessageController::class);
$request = Illuminate\Http\Request::create('/api/messages/conversations', 'GET');
app()->instance('request', $request);

$response = $controller->conversations();
echo $response->getContent();
