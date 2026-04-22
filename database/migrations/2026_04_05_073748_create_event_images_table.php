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
        Schema::create('event_images', function (Blueprint $table) {
            $table->id();
            
            // Relación con evento (RF-179)
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            
            // URL de la imagen
            $table->string('imagen_url', 255);
            
            // Orden de visualización (1-4)
            $table->tinyInteger('orden')->default(1);
            
            // Timestamps
            $table->timestamps();
            
            // Soft deletes
            $table->softDeletes();
            
            // Índices
            $table->index('event_id');
            $table->index('orden');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_images');
    }
};