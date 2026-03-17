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

        $UTC_ID = 1; // ID de UTC en la BD
        $fortyEightHoursAgo = now()->subHours(48);

        // Eliminar mensajes de otras UTs >48h
        $deleted = GlobalMessage::where('chat_type', 'universidad')
            ->where('universidad_id', '!=', $UTC_ID)
            ->where('created_at', '<', $fortyEightHoursAgo)
            ->forceDelete();

        $this->info(" Eliminados {$deleted} mensajes de otras universidades");

        return 0;
    }
}