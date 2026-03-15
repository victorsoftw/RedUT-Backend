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
        Schema::create('search_history', function (Blueprint $table) {
        $table->id();
        
        // Usuario que buscó
        $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
        
        // Texto buscado
        $table->string('query', 255);
        
        // Tipo de búsqueda
        $table->enum('tipo', ['usuario', 'publicacion', 'hashtag', 'evento', 'noticia', 'producto']);
        
        // Timestamps
        $table->timestamps();
        
        // ÍNDICES
        $table->index('user_id');
        $table->index('created_at');
        $table->index(['user_id', 'created_at']); // Para historial reciente
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_history');
    }
};
