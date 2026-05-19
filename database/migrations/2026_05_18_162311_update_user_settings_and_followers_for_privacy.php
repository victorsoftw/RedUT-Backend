<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Modificar user_settings
        Schema::table('user_settings', function (Blueprint $table) {
            // Eliminar columnas que ya no se usan según el plan
            $table->dropColumn(['dark_mode', 'post_privacy', 'allow_mentions']);
            
            // Nuevas columnas para General y Privacidad
            $table->boolean('private_account')->default(false)->after('show_online_status');
            $table->boolean('allow_message_requests')->default(true)->after('private_account');
            $table->enum('allow_tagging', ['todos', 'amigos'])->default('todos')->after('allow_message_requests');
            
            // Preferencias de notificaciones (JSON para soportar las 13 opciones sin llenar de columnas)
            $table->json('notification_preferences')->nullable()->after('allow_tagging');
        });

        // 2. Modificar followers para soportar solicitudes (pending/accepted)
        Schema::table('followers', function (Blueprint $table) {
            $table->enum('status', ['pending', 'accepted'])->default('accepted')->after('followed_id');
        });
    }

    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn(['private_account', 'allow_message_requests', 'allow_tagging', 'notification_preferences']);
            $table->boolean('dark_mode')->default(false);
            $table->enum('post_privacy', ['todos', 'amigos'])->default('todos');
            $table->boolean('allow_mentions')->default(true);
        });

        Schema::table('followers', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
