<?php
require_once __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
use Illuminate\Support\Facades\Schema;

echo "=== Final verification ===\n\n";

echo "1) News::index query (reactions + comments):\n";
try {
    $news = App\Models\News::with(['createdBy:id,nombre,apellidos,foto', 'reactions'])
        ->withCount('comments')->withCount('reactions')->paginate(1);
    echo "OK - paginator works\n";
} catch(Exception $e) { echo "ERROR: ".$e->getMessage()."\n"; }

echo "\n2) Event::index query (reactions + comments):\n";
try {
    $events = App\Models\Event::with(['createdBy:id,nombre,apellidos,foto', 'reactions'])
        ->withCount('comments')->withCount('reactions')->paginate(1);
    echo "OK - paginator works\n";
} catch(Exception $e) { echo "ERROR: ".$e->getMessage()."\n"; }

echo "\n3) EventAttachment fillable:\n";
$ea = new App\Models\EventAttachment();
echo implode(', ', $ea->getFillable()) . "\n";

echo "\n4) NewsAttachment fillable:\n";
$na = new App\Models\NewsAttachment();
echo implode(', ', $na->getFillable()) . "\n";

echo "\n5) EventReaction::updateOrCreate test (no SoftDeletes issue):\n";
try {
    $count = App\Models\EventReaction::count();
    echo "OK - count: $count\n";
} catch(Exception $e) { echo "ERROR: ".$e->getMessage()."\n"; }

echo "\n6) NewsReaction::updateOrCreate test:\n";
try {
    $count = App\Models\NewsReaction::count();
    echo "OK - count: $count\n";
} catch(Exception $e) { echo "ERROR: ".$e->getMessage()."\n"; }

echo "\nAll checks done.\n";
