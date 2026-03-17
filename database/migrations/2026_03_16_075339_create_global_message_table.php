<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('global_messages', function (Blueprint $table) {
            $table->id();
            
            // Usuario (nullable - puede ser eliminado)
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            
            // Guardar nombre del usuario (para preservar después de graduación)
            $table->string('user_nombre')->nullable();
            $table->string('user_username')->nullable();
            
            // Tipo de chat
            $table->enum('chat_type', ['universidad', 'global'])->default('universidad');
            
            // Universidad (solo para chats universitarios)
            $table->foreignId('universidad_id')->nullable()->constrained('universidades')->cascadeOnDelete();
            
            // Contenido
            $table->text('contenido');
            
            // Anónimo
            $table->boolean('is_anonymous')->default(false);
            
            // Responder/Citar mensaje
            $table->foreignId('reply_to_message_id')->nullable()->constrained('global_messages')->cascadeOnDelete();
            
            // Multimedia
            $table->boolean('tiene_multimedia')->default(false);
            
            // Moderación
            $table->boolean('moderado')->default(false);
            $table->text('razon_moderacion')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // ÍNDICES
            $table->index('user_id');
            $table->index('chat_type');
            $table->index('universidad_id');
            $table->index('created_at');
            $table->index('is_anonymous');
            $table->index('reply_to_message_id');
            $table->index(['chat_type', 'universidad_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('global_messages');
    }
};