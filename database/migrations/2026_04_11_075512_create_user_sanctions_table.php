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
        Schema::create('user_sanctions', function (Blueprint $table) {
            $table->id();
            
            // Usuario sancionado (RF-244 a RF-253)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Universidad (separación multitenancy)
            $table->foreignId('universidad_id')->constrained('universidades')->cascadeOnDelete();
            
            // Administrador que aplicó la sanción
            //$table->foreignId('admin_id')->constrained('users')->onDelete('set null');
            
            // Tipo de sanción (RF-244, RF-245, RF-246)
            $table->enum('tipo', ['advertencia', 'suspension_temporal', 'suspension_permanente']);
            
            // Duración (solo para suspensión temporal)
            $table->timestamp('fecha_inicio'); // RF-246
            $table->timestamp('fecha_fin')->nullable(); // NULL = permanente (RF-245, RF-249)
            
            // Razón de la sanción (RF-251)
            $table->text('razon');
            
            // Reporte relacionado (si existe)
            $table->foreignId('related_report_id')->nullable()->constrained('reports')->onDelete('set null');
            
            // Estado de la sanción (RF-247, RF-248, RF-252)
            $table->enum('estado', ['activa', 'revocada', 'cumplida'])->default('activa');
            
            // Revocación (RF-247)
            $table->foreignId('revoked_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('revoked_at')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Índices
            $table->index('user_id');
            $table->index('universidad_id');
            //$table->index('admin_id');
            $table->index('tipo');
            $table->index('estado');
            $table->index('fecha_inicio');
            $table->index('fecha_fin');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_sanctions');
    }
};