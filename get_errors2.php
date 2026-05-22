<?php
$log = file_get_contents(__DIR__ . '/storage/logs/laravel.log');
preg_match_all('/\[2026-05-22 \d{2}:\d{2}:\d{2}\] local\.ERROR: (.*?)(?=\[\d{4}-\d{2}-\d{2}|$)/s', $log, $matches);
foreach (array_slice($matches[0], -5) as $error) {
    echo substr($error, 0, 500) . "...\n-------------------\n";
}
