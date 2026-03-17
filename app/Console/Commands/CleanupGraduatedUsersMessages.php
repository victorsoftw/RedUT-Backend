<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Conversation;
use App\Models\Message;

class CleanupGraduatedUsersMessages extends Command
{
    protected $signature = 'messages:cleanup-graduated';
    protected $description = 'Eliminar conversaciones de usuarios egresados (RF-148)';

    public function handle()
    {
        $this->info('🧹 Iniciando limpieza de conversaciones de egresados...');

        // Usuarios egresados hace más de 1 mes
        $graduatedUsers = User::where('estado', 'egresado')
            ->where('fecha_graduacion_esperada', '<', now()->subMonth())
            ->pluck('id');

        if ($graduatedUsers->isEmpty()) {
            $this->info(' No hay usuarios egresados para limpiar');
            return 0;
        }

        // Conversaciones donde AL MENOS UN usuario se graduó
        $conversations = Conversation::where(function($query) use ($graduatedUsers) {
            $query->whereIn('user1_id', $graduatedUsers)
                  ->orWhereIn('user2_id', $graduatedUsers);
        })->pluck('id');

        if ($conversations->isEmpty()) {
            $this->info(' No hay conversaciones para eliminar');
            return 0;
        }

        // Eliminar mensajes (hard delete)
        $deletedMessages = Message::whereIn('conversation_id', $conversations)->forceDelete();

        // Eliminar conversaciones (hard delete)
        $deletedConversations = Conversation::whereIn('id', $conversations)->forceDelete();

        $this->info(" Limpieza completada:");
        $this->info("   - {$graduatedUsers->count()} usuarios egresados procesados");
        $this->info("   - {$deletedMessages} mensajes eliminados");
        $this->info("   - {$deletedConversations} conversaciones eliminadas");

        return 0;
    }
}