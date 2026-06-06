<?php
// Emergency script to safely remove maintenance mode lock if Artisan fails
$downFilePath = __DIR__ . '/../storage/framework/down';

if (file_exists($downFilePath)) {
    if (unlink($downFilePath)) {
        echo "<h1>Éxito</h1><p>El modo de mantenimiento estricto de Laravel ha sido desactivado con éxito.</p>";
    } else {
        echo "<h1>Error</h1><p>No se pudo eliminar el archivo. Verifica los permisos de escritura.</p>";
    }
} else {
    echo "<h1>Información</h1><p>El sistema no está en modo mantenimiento estricto en este momento.</p>";
}
