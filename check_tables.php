<?php
$tables = DB::select('SHOW TABLES');
$names = array_map(fn($t) => array_values((array)$t)[0], $tables);
echo implode("\n", $names);
