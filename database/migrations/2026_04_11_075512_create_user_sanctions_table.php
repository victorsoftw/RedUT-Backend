<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_sanctions', function (Blueprint $table) {
            $table->id();
            
            // Usuario sancionado
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Admin que sancionó
            $table->foreignId('sanctioned_by')->constrained('users')->cascadeOnDelete();
            
            // Tipo de sanción
            $table->enum('tipo', [
                'advertencia',
                'suspension_temporal',
                'suspension_permanente'
            ]);
            
            // Motivo
            $table->text('razon');
            
            // Fechas
            $table->timestamp('fecha_inicio');
            $table->timestamp('fecha_fin')->nullable();
            
            // Estado (mejor que boolean activa)
            $table->enum('estado', ['activa', 'revocada', 'cumplida'])->default('activa');
            
            // Reporte relacionado (opcional)
            $table->foreignId('related_report_id')->nullable()->constrained('reports')->nullOnDelete();
            
            // Revocación
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            
            $table->timestamps();
            
            // Índices
            $table->index('user_id');
            $table->index('sanctioned_by');
            $table->index('tipo');
            $table->index('estado');
            $table->index('fecha_fin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sanctions');
    }
};