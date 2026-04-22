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
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            
            // Coordinador creador (RF-186 a RF-195)
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            
            // Universidad (escalabilidad multitenancy)
            $table->foreignId('universidad_id')->constrained('universidades')->cascadeOnDelete();
            
            // Tipo y prioridad (RF-186, RF-200)
            $table->enum('tipo', ['noticia', 'anuncio']);
            $table->enum('prioridad', ['normal', 'urgente'])->default('normal');
            
            // Información básica
            $table->string('titulo', 255); // RF-187
            $table->text('contenido'); // RF-188
            
            // Imagen de portada (primera imagen seleccionada) (RF-189)
            $table->string('imagen_portada', 255)->nullable();
            
            // Control de publicación (RF-191)
            $table->boolean('publicado')->default(false);
            $table->timestamp('fecha_publicacion')->nullable();
            
            // Métricas
            $table->integer('vistas')->default(0);
            
            // Timestamps estándar
            $table->timestamps();
            
            // Soft deletes (RF-193)
            $table->softDeletes();
            
            // Índices para búsquedas y filtros (RF-198)
            $table->index('created_by');
            $table->index('universidad_id');
            $table->index('tipo');
            $table->index('prioridad');
            $table->index('publicado');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};