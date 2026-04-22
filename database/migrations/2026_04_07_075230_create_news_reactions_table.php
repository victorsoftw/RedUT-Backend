<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('news_reactions', function (Blueprint $table) {
            $table->id();
            
            // Relación con noticia/anuncio (RF-117 - Módulo 10 Estudiante)
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            
            // Usuario que reacciona (estudiante)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Emoji de reacción (👍, ❤️, 😮, 😂, 😢, 🔥)
            $table->string('emoji', 10);
            
            // Timestamps
            $table->timestamps();
            
            // Un usuario solo puede reaccionar una vez por noticia/anuncio
            $table->unique(['user_id', 'news_id'], 'unique_user_news');
            
            // Índices
            $table->index('news_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_reactions');
    }
};