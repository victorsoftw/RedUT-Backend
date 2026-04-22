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
        Schema::create('event_reactions', function (Blueprint $table) {
            $table->id();
            
            // Relación con evento (RF-186)
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            
            // Usuario que reacciona (estudiante)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Emoji de reacción (👍, ❤️, 😮, 😂, 😢, 🔥)
            $table->string('emoji', 10);
            
            // Timestamps
            $table->timestamps();
            
            // Un usuario solo puede reaccionar una vez por evento
            $table->unique(['user_id', 'event_id'], 'unique_user_event');
            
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
        Schema::dropIfExists('event_reactions');
    }
};