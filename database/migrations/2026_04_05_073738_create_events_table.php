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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            
            // Coordinador creador (RF-173)
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            
            // Universidad (escalabilidad multitenancy)
            $table->foreignId('universidad_id')->constrained('universidades')->cascadeOnDelete();

            // Información básica del evento
            $table->string('titulo', 255); // RF-174
            $table->text('descripcion'); // RF-175
            $table->string('lugar', 255); // RF-177
            
            // Fechas y horarios (RF-176)
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            
            // Categoría (RF-178)
            $table->enum('categoria', ['academico', 'cultural', 'deportivo', 'social']);
            
            // Imagen de portada (opcional)
            $table->string('imagen_portada', 255)->nullable();
            
            // Visibilidad (RF-188)
            $table->enum('visibilidad', ['todos'])->default('todos');
            
            // Control de publicación (RF-181)
            $table->boolean('publicado')->default(false);
            $table->timestamp('fecha_publicacion')->nullable();
            
            // Estado del evento
            $table->enum('estado', ['activo', 'cancelado', 'finalizado'])->default('activo');
            
            // Métricas
            $table->integer('vistas')->default(0);
            
            // Timestamps estándar
            $table->timestamps();
            
            // Soft deletes (RF-183)
            $table->softDeletes();
            
            // Índices para búsquedas y filtros (RF-190)
            $table->index('created_by');
            // Agregar índice para consultas por universidad
            $table->index('universidad_id');
            $table->index('categoria');
            $table->index('fecha_inicio');
            $table->index('publicado');
            $table->index('estado');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};