<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $result = now()->subMonth()->greaterThan('invalid-date');
    var_dump($result);
} catch (\Throwable $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
