<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GlobalMessage;

class CleanupUniversityMessages extends Command
{
    protected $signature = 'messages:cleanup-universities';
    protected $description = 'Eliminar mensajes de otras UTs >48 horas (RF-145)';

    public function handle()
    {
        $this->info('🧹 Iniciando limpieza de mensajes universitarios...');

        // Ya no se borra nada: cada universidad tiene su propio chat permanente
        // (antes se borraban a las 48 h los mensajes de universidades distintas a la UTC).
        $this->info('Sin cambios: los chats de cada universidad se conservan.');

        return 0;
    }
}