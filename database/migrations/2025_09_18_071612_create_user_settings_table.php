<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // RF-151: Tema visual (modo claro/oscuro)
            $table->boolean('dark_mode')->default(false);
            
            // RF-149: Privacidad de publicaciones (todos o solo amigos)
            $table->enum('post_privacy', ['todos', 'amigos'])->default('todos');
            
            // RF-150: Permitir menciones (en posts, comentarios y chat global)
            $table->boolean('allow_mentions')->default(true);
            
            // Extra: Mostrar estado en línea
            $table->boolean('show_online_status')->default(true);
            
            $table->timestamps();
            
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};