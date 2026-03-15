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
        Schema::create('message_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->cascadeOnDelete();
            
            // Tipo de multimedia
            $table->enum('tipo', ['imagen', 'video']);
            
            // URL del archivo
            $table->string('media_url');
            
            // Metadatos
            $table->decimal('tamano_mb', 8, 2)->nullable();
            $table->integer('duracion_segundos')->nullable(); // Para videos
            
            $table->timestamps();
            
            $table->index('message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_media');
    }
};
