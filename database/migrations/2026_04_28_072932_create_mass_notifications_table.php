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
        Schema::create('mass_notifications', function (Blueprint $table) {
            $table->id();
            
            // Superadmin que envió (RF-361 a RF-364)
            $table->foreignId('sent_by')->constrained('users')->cascadeOnDelete();
            
            // Contenido de la notificación
            $table->string('titulo', 255);
            $table->text('mensaje');
            
            // Tipo de notificación masiva
            $table->enum('tipo', ['general', 'urgente', 'mantenimiento', 'academico']);
            
            // Filtros de destinatarios
            $table->enum('destinatarios', [
                'todos',
                'por_carrera',
                'por_direccion'
            ]);
            
            // IDs de filtro (nullable)
            $table->foreignId('carrera_id')->nullable()->constrained('carreras')->nullOnDelete();
            $table->foreignId('direccion_id')->nullable()->constrained('direcciones_academicas')->nullOnDelete();
            
            // Estadísticas de envío
            $table->integer('total_destinatarios')->default(0);
            $table->integer('total_enviadas')->default(0);
            $table->integer('total_leidas')->default(0);
            
            // Estado del envío
            $table->enum('estado', ['pendiente', 'enviando', 'completado', 'fallido'])->default('pendiente');
            
            // Timestamps
            $table->timestamp('enviado_at')->nullable();
            $table->timestamps();
            
            // Índices
            $table->index('sent_by');
            $table->index('destinatarios');
            $table->index('carrera_id');
            $table->index('direccion_id');
            $table->index('estado');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mass_notifications');
    }
};