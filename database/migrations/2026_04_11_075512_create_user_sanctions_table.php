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
            
            // Usuario sancionado (RF-278 a RF-287)
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            // Admin que aplicó la sanción
            $table->foreignId('sanctioned_by')->constrained('users')->nullOnDelete();
            
            // Tipo de sanción
            $table->enum('tipo', [
                'advertencia',
                'suspension_temporal',
                'suspension_permanente'
            ]);
            
            // Motivo de la sanción
            $table->text('razon');
            
            // Fechas
            $table->timestamp('fecha_inicio');
            $table->timestamp('fecha_fin')->nullable(); // Solo para suspensión temporal
            
            // Estado de la sanción
            $table->boolean('activa')->default(true);
            
            // Reactivación (RF-281)
            $table->foreignId('reactivada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reactivada_at')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Índices
            $table->index('user_id');
            $table->index('tipo');
            $table->index('activa');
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