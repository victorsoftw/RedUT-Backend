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
        Schema::create('event_attachments', function (Blueprint $table) {
            $table->id();
            
            // Relación con evento (RF-180)
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            
            // Información del archivo
            $table->string('archivo_url', 255);
            $table->string('nombre_archivo', 255);
            $table->string('tipo_archivo', 50); // pdf, docx, xlsx, etc.
            $table->decimal('tamano_mb', 8, 2);
            
            // Timestamps
            $table->timestamps();
            
            // Índice
            $table->index('event_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_attachments');
    }
};