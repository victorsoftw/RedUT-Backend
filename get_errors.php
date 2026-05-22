<?php
$log = file_get_contents(__DIR__ . '/storage/logs/laravel.log');
preg_match_all('/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] local\.ERROR: (.*?\n(?:\[stacktrace\]\n.*?\n.*?\n.*?\n)?)/s', $log, $matches);
$errors = array_slice($matches[0], -5);
foreach ($errors as $error) {
    echo $error . "\n-------------------\n";
}
