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
        Schema::create('news_attachments', function (Blueprint $table) {
            $table->id();
            
            // Relación con noticia/anuncio (RF-190)
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            
            // Información del archivo
            $table->string('archivo_url', 255);
            $table->string('nombre_archivo', 255);
            $table->string('tipo_archivo', 50); // pdf, docx, xlsx, etc.
            $table->decimal('tamano_mb', 8, 2);
            
            // Timestamps
            $table->timestamps();
            
            // Índice
            $table->index('news_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_attachments');
    }
};