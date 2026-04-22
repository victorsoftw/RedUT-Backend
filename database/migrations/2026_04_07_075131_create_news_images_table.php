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
        Schema::create('news_images', function (Blueprint $table) {
            $table->id();
            
            // Relación con noticia/anuncio (RF-189)
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            
            // URL de la imagen
            $table->string('imagen_url', 255);
            
            // Orden de visualización
            // Noticias: 1-5
            // Anuncios: 1-3
            $table->tinyInteger('orden')->default(1);
            
            // Timestamps
            $table->timestamps();
            
            // Soft deletes
            $table->softDeletes();
            
            // Índices
            $table->index('news_id');
            $table->index('orden');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_images');
    }
};