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
        Schema::create('event_comments', function (Blueprint $table) {
            $table->id();
            
            // Relación con evento (RF-187)
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            
            // Usuario que comenta (estudiante)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Contenido del comentario
            $table->text('contenido');
            
            // Timestamps
            $table->timestamps();
            
            // Soft deletes
            $table->softDeletes();
            
            // Índices
            $table->index('event_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_comments');
    }
};