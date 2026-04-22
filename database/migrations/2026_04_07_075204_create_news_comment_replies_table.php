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
        Schema::create('news_comment_replies', function (Blueprint $table) {
            $table->id();
            
            // Relación con comentario (RF-195)
            $table->foreignId('comment_id')->constrained('news_comments')->cascadeOnDelete();
            
            // Usuario que responde (coordinador o estudiante)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Contenido de la respuesta
            $table->text('contenido');
            
            // Timestamps
            $table->timestamps();
            
            // Soft deletes
            $table->softDeletes();
            
            // Índices
            $table->index('comment_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_comment_replies');
    }
};